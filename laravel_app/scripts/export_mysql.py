"""Export the current SQLite data through real Laravel MySQL migrations and mysqldump.
Uses an isolated, temporary loopback-only MariaDB instance; never changes .env or live data.
Requires PHP with PDO MySQL/SQLite and a MariaDB installation (mysql_install_db on Windows).
"""
import argparse
import hashlib
import http.cookiejar
import json
import os
import re
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from contextlib import closing
from datetime import datetime
from pathlib import Path
from zoneinfo import ZoneInfo


def run_export():
    parser = argparse.ArgumentParser()
    parser.add_argument('--php', default='C:/xampp/php/php.exe')
    parser.add_argument('--mysql-bin', default='C:/xampp/mysql/bin')
    parser.add_argument('--source', default=None)
    parser.add_argument('--output', default=None)
    args = parser.parse_args()
    app = Path(__file__).resolve().parents[1]
    workspace = app.parent
    source = Path(args.source or app/'database/jaju.sqlite').resolve()
    now = datetime.now(ZoneInfo('Asia/Ho_Chi_Minh'))
    output = Path(args.output or workspace/'exports'/f'JaJu_Boutique_{now:%Y-%m-%d}.sql').resolve()
    if not source.is_file() or output.is_relative_to(workspace/'public_html'):
        raise RuntimeError('Source must exist and SQL output must stay outside public_html.')
    output.parent.mkdir(parents=True, exist_ok=True)
    binaries = {name: Path(args.mysql_bin)/(name+'.exe' if os.name=='nt' else name) for name in ['mysql_install_db','mysqld','mysql','mysqldump','mysqladmin']}
    for executable in [Path(args.php), *binaries.values()]:
        if not executable.is_file():
            raise RuntimeError('Missing executable: '+str(executable))
    env_hash = hashlib.sha256((app/'.env').read_bytes()).hexdigest()
    flags = subprocess.CREATE_NO_WINDOW if os.name == 'nt' else 0
    temp_root = (app/'storage/app').resolve()
    temp_root.mkdir(parents=True, exist_ok=True)

    def run(command, *, env=None, input_file=None, timeout=90):
        if input_file:
            with input_file.open('rb') as sql_input:
                result = subprocess.run([str(x) for x in command], cwd=app, env=env, stdin=sql_input, capture_output=True, creationflags=flags, timeout=timeout)
        else:
            result = subprocess.run([str(x) for x in command], cwd=app, env=env, capture_output=True, creationflags=flags, timeout=timeout)
        if result.returncode:
            raise RuntimeError(result.stderr.decode('utf-8','replace')+'\n'+result.stdout.decode('utf-8','replace'))
        return result.stdout.decode('utf-8','replace')

    with tempfile.TemporaryDirectory(prefix='jaju-sql-export-', dir=temp_root) as temp:
        work = Path(temp).resolve()
        # The cleanup target must remain inside this task-owned directory.
        assert work.is_relative_to(temp_root) and work.name.startswith('jaju-sql-export-')
        snapshot_path = work/'source.sqlite'
        with closing(sqlite3.connect(source.as_uri()+'?mode=ro', uri=True)) as original:
            with closing(sqlite3.connect(snapshot_path)) as snapshot:
                original.backup(snapshot)
                if snapshot.execute('PRAGMA quick_check').fetchone()[0] != 'ok':
                    raise RuntimeError('SQLite integrity check failed.')
                if snapshot.execute('PRAGMA foreign_key_check').fetchall():
                    raise RuntimeError('SQLite foreign key violations found.')
                omitted = {}
                for table in ['sessions','password_reset_tokens','cache','cache_locks','jobs','job_batches','failed_jobs']:
                    omitted[table] = snapshot.execute(f'SELECT COUNT(*) FROM `{table}`').fetchone()[0]
                    snapshot.execute(f'DELETE FROM `{table}`')
                snapshot.execute('UPDATE users SET remember_token=NULL')
                snapshot.commit()
        with socket.socket() as port_probe:
            port_probe.bind(('127.0.0.1', 0))
            port = port_probe.getsockname()[1]
        data_directory = work/'mysql-data'
        print('Initializing isolated MariaDB...', flush=True)
        run([binaries['mysql_install_db'], '--datadir='+str(data_directory), '--port='+str(port)], timeout=120)
        server_log = (work/'mysql.log').open('wb')
        db_server = subprocess.Popen([str(binaries['mysqld']), '--no-defaults', '--basedir='+str(Path(args.mysql_bin).parent), '--datadir='+str(data_directory), '--port='+str(port), '--bind-address=127.0.0.1', '--skip-log-bin', '--innodb-buffer-pool-size=32M', '--max-connections=16', '--character-set-server=utf8mb4', '--collation-server=utf8mb4_unicode_ci', '--console'], stdout=server_log, stderr=server_log, creationflags=flags, cwd=work)
        connection = ['--no-defaults','--protocol=tcp','--host=127.0.0.1','--port='+str(port),'--user=root','--default-character-set=utf8mb4']
        env = {**os.environ,'APP_ENV':'testing','APP_URL':'http://127.0.0.1:8092','DB_URL':'','DB_CONNECTION':'mysql','DB_HOST':'127.0.0.1','DB_PORT':str(port),'DB_DATABASE':'jaju_export','DB_USERNAME':'root','DB_PASSWORD':'','DB_SOCKET':'','DB_COLLATION':'utf8mb4_unicode_ci','APP_CONFIG_CACHE':str(work/'no-config-cache.php'),'SESSION_SECURE_COOKIE':'false','SESSION_DRIVER':'file','SESSION_FILES':str(work/'sessions'),'MAIL_MAILER':'array','CACHE_STORE':'array'}
        web_server = None
        web_log = None
        try:
            for attempt in range(80):
                if db_server.poll() is not None:
                    raise RuntimeError((work/'mysql.log').read_text(encoding='utf-8',errors='replace'))
                ping = subprocess.run([str(binaries['mysqladmin']), *connection, 'ping'], capture_output=True, creationflags=flags)
                if ping.returncode == 0:
                    break
                time.sleep(.25)
            else:
                raise RuntimeError('Temporary MariaDB did not become ready.')
            run([binaries['mysql'],*connection,'-e','CREATE DATABASE jaju_export CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE jaju_verify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'])
            print('Building schema from current migrations...', flush=True)
            run([args.php,'artisan','migrate','--force'],env=env)
            summary = json.loads(run([args.php,'scripts/export-data.php','--mode=transfer','--source='+str(snapshot_path)],env=env))
            print(f"Transferred {summary['tables']} tables / {summary['rows']} rows.",flush=True)
            raw_dump = work/'dump.sql'
            run([binaries['mysqldump'],*connection,'--single-transaction','--skip-lock-tables','--skip-add-drop-table','--skip-add-locks','--skip-disable-keys','--skip-comments','--skip-dump-date','--skip-triggers','--complete-insert','--skip-extended-insert','--hex-blob','--order-by-primary','--result-file='+str(raw_dump),'jaju_export'])
            header = ('-- JaJu Boutique - current schema and sample/business data\n'
                      f'-- Exported {now:%Y-%m-%d %H:%M:%S %z} (Asia/Ho_Chi_Minh)\n'
                      '-- Target: a NEW EMPTY MySQL 8 / MariaDB 10.4+ database.\n'
                      '-- Includes migration history; do not import the legacy thabero.sql.\n'
                      '-- No DROP TABLE, CREATE DATABASE, USE, LOCK TABLES, or server credentials.\n'
                      '-- Runtime sessions/reset tokens/cache/jobs omitted; remember tokens cleared.\n'
                      '-- Passwords are preserved as existing hashes; images remain filesystem paths.\n\n').encode('utf-8')
            sql = header+raw_dump.read_bytes()
            text = sql.decode('utf-8')
            if re.search(r'^\s*(?:DROP\s+(?:TABLE|DATABASE)|CREATE\s+DATABASE|USE\s+|LOCK\s+TABLES)',text,re.M|re.I):
                raise RuntimeError('Unexpected destructive or database-specific statement in dump.')
            candidate = work/'candidate.sql'
            candidate.write_bytes(sql)
            print('Importing SQL into a second empty database and comparing every table...',flush=True)
            run([binaries['mysql'],*connection,'jaju_verify'],input_file=candidate)
            verify_env = {**env,'DB_DATABASE':'jaju_verify'}
            verified = json.loads(run([args.php,'scripts/export-data.php','--mode=verify','--source='+str(snapshot_path)],env=verify_env))
            if verified != summary:
                raise RuntimeError('Imported data or schema summary differs from snapshot.')
            migration_status = run([args.php,'artisan','migrate','--force'],env=verify_env)
            if 'Nothing to migrate' not in migration_status:
                raise RuntimeError('Imported migration history did not mark the current schema as complete.')

            # Verify the current application against the restored MariaDB data.
            web_log=(work/'web.log').open('wb')
            web_server=subprocess.Popen([args.php,'-S','127.0.0.1:8092','-t',str(workspace/'public_html'),str(app/'routes/host-router.php')],cwd=app,env=verify_env,stdout=web_log,stderr=web_log,creationflags=flags)
            checks=[]
            base='http://127.0.0.1:8092'

            class Client:
                def __init__(self):
                    self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
                    self.body='';self.url=''
                def request(self,path,data=None):
                    if path.startswith(base):path=path[len(base):]
                    req=urllib.request.Request(base+path,data=urllib.parse.urlencode(data).encode() if data is not None else None,headers={'Referer':self.url} if data is not None and self.url else {})
                    try:resp=self.opener.open(req,timeout=20)
                    except urllib.error.HTTPError as error:resp=error
                    self.body=resp.read().decode('utf-8','replace');self.url=resp.url
                    return resp.status
                def post(self,path,data):
                    token=re.search(r'name="_token" value="([^"]+)"',self.body).group(1)
                    return self.request(path,{'_token':token,**data})

            def check(name,ok):
                if not ok:raise RuntimeError('Restored MySQL application check failed: '+name)
                checks.append(name)

            client=Client()
            for attempt in range(60):
                try:
                    if client.request('/')==200:break
                except OSError:time.sleep(.25)
            check('storefront_home', 'JaJu' in client.body)
            for path in ['/shop','/collections/sac-dep','/contact','/journal','/admin/login']:
                check('GET '+path,client.request(path)==200)
            check('dedicated_admin_login',client.post('/admin/login',{'email':'admin@jaju.test','password':'JaJu@Demo2026!'})==200 and client.url.endswith('/admin'))
            for path in ['/admin/orders','/admin/products','/admin/inventory','/admin/returns','/admin/reports','/admin/customers','/admin/settings','/admin/audits']:
                check('GET '+path,client.request(path)==200)
            client.request('/account')
            client.post('/logout',{})
            client.request('/login')
            check('imported_customer_password',client.post('/login',{'email':'customer@jaju.test','password':'JaJu@Demo2026!'})==200 and client.url.endswith('/account'))
            order_url=re.search(r'href="(/orders/[^"]+)"',client.body)
            check('customer_order_ownership',bool(order_url) and client.request(order_url.group(1))==200)
            client.request('/admin/login')
            client.post('/logout',{})
            client.request('/admin/login')
            client.post('/admin/login',{'email':'customer@jaju.test','password':'JaJu@Demo2026!'})
            check('customer_denied_admin_login','không thể đăng nhập' in client.body and client.url.endswith('/admin/login'))
            with closing(sqlite3.connect(snapshot_path)) as fixture:
                variant=fixture.execute('SELECT v.id,p.slug FROM jaju_variants v JOIN jaju_products p ON p.id=v.product_id WHERE v.stock>5 AND p.status="active" LIMIT 1').fetchone()
            client.request('/products/'+variant[1])
            check('cart_on_restored_mysql',client.post('/cart',{'variant_id':variant[0],'quantity':1})==200)
            client.request('/checkout')
            token=re.search(r'name="checkout_token" value="([^"]+)"',client.body).group(1)
            check('checkout_on_restored_mysql',client.post('/checkout',{'checkout_token':token,'name':'SQL import verification','email':'sql-qa@example.test','phone':'202-555-0145','line1':'123 Test Street','city':'Houston','region':'TX','postal':'77001','payment_method':'zelle','terms':1})==200 and '/orders/' in client.url and 'signature=' in client.url)
            # Publish the SQL only after a successful round trip and application checks.
            output.write_bytes(sql)
            report={**verified,'exported_at':now.isoformat(),'server_version':run([binaries['mysql'],*connection,'--batch','--skip-column-names','-e','SELECT VERSION();']).strip(),'sql_file':output.name,'sql_bytes':len(sql),'sql_sha256':hashlib.sha256(sql).hexdigest(),'runtime_rows_excluded':omitted,'remember_tokens_cleared':True,'restored_application_checks':checks,'migration_history_verified':True,'source_database_unchanged':True}
            if hashlib.sha256((app/'.env').read_bytes()).hexdigest()!=env_hash:
                raise RuntimeError('The project environment file unexpectedly changed.')
            output.with_suffix('.verification.json').write_text(json.dumps(report,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
            print(json.dumps({'file':str(output),'tables':verified['tables'],'rows':verified['rows'],'foreign_keys':verified['foreign_keys'],'restored_app_checks':len(checks),'bytes':len(sql),'sha256':report['sql_sha256']},ensure_ascii=False),flush=True)
        finally:
            if web_server:
                web_server.terminate();web_server.wait(timeout=15)
            if web_log:web_log.close()
            try:
                subprocess.run([str(binaries['mysqladmin']),*connection,'shutdown'],capture_output=True,creationflags=flags,timeout=15)
            except (OSError,subprocess.TimeoutExpired):pass
            if db_server.poll() is None:
                db_server.terminate()
            db_server.wait(timeout=15)
            server_log.close()


if __name__=='__main__':
    run_export()
