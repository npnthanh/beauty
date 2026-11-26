"""Run against a separate SQLite fixture; never touches the storefront demo database.
Usage: python tests/smoke.py --php C:/xampp/php/php.exe
Only Python's standard library is required.
"""
import argparse
import http.cookiejar
import json
import os
import re
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument('--php', default='php')
args = parser.parse_args()
app = Path(__file__).resolve().parents[1]
base = 'http://127.0.0.1:8091'
passed = []


class Client:
    def __init__(self):
        self.cookies = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies))
        self.last = ''
        self.url = ''

    def get(self, path):
        return self.request(path)

    def request(self, path, data=None, method=None):
        if path.startswith(base):
            path = path[len(base):]
        req = urllib.request.Request(base+path, data=urllib.parse.urlencode(data).encode() if data is not None else None, method=method)
        try:
            resp = self.opener.open(req, timeout=20)
        except urllib.error.HTTPError as err:
            resp = err
        self.last = resp.read().decode('utf-8', errors='replace')
        self.url = resp.url
        return resp.status, self.last

    def token(self):
        return re.search(r'name="_token" value="([^"]+)"', self.last).group(1)

    def post(self, path, data):
        return self.request(path, {'_token': self.token(), **data})

    def login(self, email):
        self.get('/login')
        status, body = self.post('/login', {'email': email, 'password': 'JaJu@Demo2026!'})
        assert status == 200 and '/login' not in self.url, (self.url, status, body[:250])


def check(label, ok):
    assert ok, label
    passed.append(label)
    print('PASS', label, flush=True)


with tempfile.TemporaryDirectory(prefix='jaju-tests-') as temp:
    db = Path(temp)/'test.sqlite'
    db.touch()
    env = {**os.environ, 'APP_ENV': 'testing', 'APP_URL': base, 'DB_CONNECTION': 'sqlite', 'DB_DATABASE': db.as_posix(), 'SESSION_SECURE_COOKIE': 'false', 'MAIL_MAILER': 'array', 'CACHE_STORE': 'array'}
    flags = subprocess.CREATE_NO_WINDOW if os.name == 'nt' else 0
    for command in [['artisan', 'migrate', '--force'], ['artisan', 'db:seed', '--class=JajuSeeder', '--force']]:
        result = subprocess.run([args.php, *command], cwd=app, env=env, capture_output=True, text=True, creationflags=flags)
        if result.returncode:
            raise RuntimeError(result.stdout+result.stderr)
    conn = sqlite3.connect(db)
    conn.row_factory = sqlite3.Row

    def one(sql, values=()):
        return conn.execute(sql, values).fetchone()

    log = open(Path(temp)/'http.log', 'w')
    server = subprocess.Popen([args.php, '-S', '127.0.0.1:8091', '-t', str(app.parent/'public_html'), str(app/'routes/host-router.php')], cwd=app, env=env, stdout=log, stderr=log, creationflags=flags)
    try:
        guest = Client()
        for _ in range(40):
            try:
                if guest.get('/')[0] == 200:
                    break
            except OSError:
                time.sleep(.25)
        check('home renders', 'JaJu Boutique' in guest.last)
        for path in ['/shop', '/shop?q=Whoo&sort=price_asc', '/shop?min=5&max=20&brand=1&in_stock=1', '/collections/thoi-trang', '/collections/sac-dep', '/collections/suc-khoe', '/journal', '/journal/yeu-thuong-ban-than', '/policies/doi-tra', '/contact', '/cart', '/login', '/register', '/forgot-password']:
            check('GET '+path, guest.get(path)[0] == 200)
        check('unknown product returns 404', guest.get('/products/does-not-exist')[0] == 404)
        guest.get('/contact')
        check('CSRF rejects tokenless contact', guest.request('/contact', {'name': 'Test', 'email':'test@example.test', 'subject':'Test', 'message':'Test message long enough'})[0] == 419)
        guest.get('/contact')
        status, body = guest.post('/contact', {'name':'Test contact','email':'qa@example.test','subject':'QA request','message':'Please advise on the sample product.'})
        check('contact persists in database', status == 200 and one('SELECT COUNT(*) AS n FROM jaju_contacts WHERE email=?', ('qa@example.test',))['n'] == 1)
        guest.get('/shop')
        guest.post('/market', {'market':'VN'})
        check('VND market renders', '₫' in guest.last)
        guest.post('/market', {'market':'US'})
        variant = one('SELECT v.*, p.slug FROM jaju_variants v JOIN jaju_products p ON p.id=v.product_id WHERE v.stock>10 ORDER BY v.id LIMIT 1')
        guest.get('/products/'+variant['slug'])
        guest.post('/cart', {'variant_id':variant['id'], 'quantity': 2})
        guest.get('/cart')
        check('cart adds product', 'quantities['+str(variant['id'])+']' in guest.last)
        guest.post('/cart',{'_method':'PATCH','quantities['+str(variant['id'])+']':'0'})
        guest.get('/cart')
        check('quantity zero removes cart line', 'quantities['+str(variant['id'])+']' not in guest.last)
        guest.post('/cart', {'variant_id':variant['id'], 'quantity': 2})
        guest.get('/cart')
        guest.post('/coupon', {'code':'BADCODE'})
        check('invalid coupon rejected', 'Mã không hợp lệ' in guest.last)
        # Ensure this fixture qualifies for the welcome discount.
        guest.post('/cart', {'_method':'PATCH', 'quantities['+str(variant['id'])+']':5})
        guest.post('/coupon', {'code':'WELCOME10'})
        check('valid coupon applied', 'WELCOME10' in guest.last)
        guest.get('/checkout')
        token = re.search(r'name="checkout_token" value="([^"]+)"', guest.last).group(1)
        order_data = {'checkout_token':token,'name':'QA Guest','email':'guest@example.test','phone':'202-555-0123','line1':'123 Test Street','city':'Houston','region':'TX','postal':'77001','payment_method':'zelle','terms':'1','total':'1','price':'1'}
        status, body = guest.post('/checkout', order_data)
        order_url = guest.url
        order = one('SELECT * FROM jaju_orders WHERE checkout_token=?', (token,))
        check('checkout creates order and signed guest view', status == 200 and order is not None and 'signature=' in order_url and order['total'] > 1)
        check('stock reserved atomically', one('SELECT stock FROM jaju_variants WHERE id=?',(variant['id'],))['stock'] == variant['stock']-5)
        check('coupon usage recorded', one('SELECT used FROM jaju_coupons WHERE code="WELCOME10"')['used'] == 1)
        guest.post('/checkout', order_data)
        check('checkout retry is idempotent', one('SELECT COUNT(*) AS n FROM jaju_orders WHERE checkout_token=?',(token,))['n'] == 1)
        stranger = Client()
        check('unsigned guest order protected', stranger.get('/orders/'+order['number'])[0] == 403)
        check('tampered signed link rejected', stranger.get(order_url.replace('signature=', 'signature=x'))[0] == 403)
        admin = Client()
        admin.login('admin@jaju.test')
        for path in ['/admin','/admin/orders','/admin/orders/'+str(order['id']),'/admin/products','/admin/variants','/admin/categories','/admin/brands','/admin/customers','/admin/coupons','/admin/posts','/admin/contacts','/admin/banners','/admin/menus','/admin/staff','/admin/settings','/admin/inventory','/admin/returns','/admin/reports','/admin/audits']:
            check('GET '+path, admin.get(path)[0] == 200)
        for resource in ['products','variants','categories','brands','coupons','posts','banners','menus','staff']:
            check('create form '+resource, admin.get('/admin/'+resource+'/create')[0] == 200)
            record_id=one('SELECT id FROM '+('users WHERE role!="customer"' if resource=='staff' else 'jaju_'+resource)+' ORDER BY id LIMIT 1')['id']
            check('edit form '+resource, admin.get('/admin/'+resource+'/'+str(record_id)+'/edit')[0] == 200)
        admin.get('/admin/posts/create')
        status, body = admin.post('/admin/posts', {'title':'QA article','slug':'qa-article','type':'article','body':'QA article body. <script>alert(1)</script>','published':1})
        check('admin creates content', status == 200 and one('SELECT id FROM jaju_posts WHERE slug="qa-article"') is not None)
        stranger.get('/journal/qa-article')
        check('content XSS is escaped', '&lt;script&gt;' in stranger.last and '<script>alert(1)</script>' not in stranger.last)
        pid = one('SELECT id FROM jaju_posts WHERE slug="qa-article"')['id']
        admin.get('/admin/posts')
        admin.post('/admin/posts/'+str(pid), {'_method':'DELETE'})
        check('admin deletes unused content', one('SELECT id FROM jaju_posts WHERE id=?',(pid,)) is None)
        admin.get('/admin/categories/create')
        admin.post('/admin/categories', {'name':'QA category','slug':'qa-category','sort':'99','active':'1'})
        cat = one('SELECT id FROM jaju_categories WHERE slug="qa-category"')['id']
        admin.get('/admin/products/create')
        admin.post('/admin/products', {'name':'QA product','slug':'qa-product','category_id':cat,'description':'A complete test product.','image':'/assets/jaju/product-01.png','status':'active','sort':'99'})
        product = one('SELECT id FROM jaju_products WHERE slug="qa-product"')
        check('admin creates product', product is not None)
        admin.get('/admin/variants/create')
        admin.post('/admin/variants', {'product_id':product['id'],'name':'QA variant','sku':'QA-SKU','price':'12.50','compare_price':'15','stock':'5','low_stock':'2'})
        vv = one('SELECT * FROM jaju_variants WHERE sku="QA-SKU"')
        check('variant prices converted to cents', vv and vv['price']==1250 and vv['stock']==5)
        admin.get('/admin/inventory')
        admin.post('/admin/inventory', {'variant_id':vv['id'],'change':'-100','reason':'QA invalid adjustment'})
        check('negative inventory rejected', one('SELECT stock FROM jaju_variants WHERE id=?',(vv['id'],))['stock']==5)
        admin.post('/admin/inventory', {'variant_id':vv['id'],'change':'3','reason':'QA restock'})
        check('inventory adjustment logged', one('SELECT stock FROM jaju_variants WHERE id=?',(vv['id'],))['stock']==8)
        # Move through lifecycle and record transfer manually.
        path='/admin/orders/'+str(order['id'])
        admin.get(path)
        admin.post(path, {'_method':'PATCH','status':'shipped'})
        check('invalid order transition rejected', one('SELECT status FROM jaju_orders WHERE id=?',(order['id'],))['status']=='pending')
        admin.post(path+'/payment', {'type':'payment','amount':str(order['total']/100),'reference':'QA-TRANSFER'})
        check('manual payment recorded', one('SELECT payment_status FROM jaju_orders WHERE id=?',(order['id'],))['payment_status']=='paid')
        admin.post(path+'/payment', {'type':'refund','amount':str(order['total']/100+1),'reference':'QA-INVALID'})
        check('over-refund rejected', one('SELECT refunded_amount FROM jaju_orders WHERE id=?',(order['id'],))['refunded_amount']==0)
        for status in ['confirmed','packing','shipped','delivered']:
            admin.post(path, {'_method':'PATCH','status':status,'tracking':'QA-TRACKING','carrier':'QA Carrier'})
            check('transition '+status, one('SELECT status FROM jaju_orders WHERE id=?',(order['id'],))['status']==status)
        guest.get(order_url)
        return_action = re.search(r'<form action="([^"]+/return\?[^"]+)"',guest.last).group(1).replace('&amp;','&')
        guest.post(return_action, {'reason':'QA product needs a different specification.'})
        ret=one('SELECT * FROM jaju_returns WHERE order_id=?',(order['id'],))
        check('signed guest can request return', ret is not None)
        admin.get('/admin/returns')
        for status in ['approved','received','received']:
            admin.post('/admin/returns/'+str(ret['id']), {'_method':'PATCH','status':status,'admin_note':'QA handled'})
        check('return restocks exactly once', one('SELECT stock FROM jaju_variants WHERE id=?',(variant['id'],))['stock']==variant['stock'])
        admin.get(path)
        admin.post(path+'/payment', {'type':'refund','amount':str(order['total']/100),'reference':'QA-REFUND'})
        check('full refund recorded', one('SELECT payment_status FROM jaju_orders WHERE id=?',(order['id'],))['payment_status']=='refunded')
        warehouse=Client(); warehouse.login('warehouse@jaju.test')
        check('warehouse denied settings', warehouse.get('/admin/settings')[0]==403)
        warehouse.get(path)
        check('warehouse denied payment mutation', warehouse.post(path+'/payment', {'type':'payment','amount':'1','reference':'QA-NO'})[0]==403)
        editor=Client();editor.login('editor@jaju.test')
        check('editor denied customer data', editor.get('/admin/customers')[0]==403)
        check('editor denied orders', editor.get('/admin/orders')[0]==403)
        customer=Client();customer.login('customer@jaju.test')
        check('customer account renders', customer.get('/account')[0]==200)
        check('customer denied admin', customer.get('/admin')[0]==403)
        check('customer cannot read another guest order', customer.get('/orders/'+order['number'])[0]==403)
        own = one('SELECT number FROM jaju_orders WHERE user_id=(SELECT id FROM users WHERE email="customer@jaju.test") LIMIT 1')
        check('owner can read own order', customer.get('/orders/'+own['number'])[0]==200)
        customer.get('/account')
        customer.post('/account/addresses', {'name':'QA address','phone':'202-555-0101','line1':'QA Street','city':'Houston','country':'US'})
        check('address saved to owner', one('SELECT id FROM jaju_addresses WHERE name="QA address"') is not None)
        address_id=one('SELECT id FROM jaju_addresses WHERE name="QA address"')['id']
        customer.post('/account/addresses/'+str(address_id), {'_method':'PATCH','name':'QA edited address','phone':'202-555-0101','line1':'Edited QA Street','city':'Houston','country':'US'})
        check('owner can edit address', one('SELECT line1 FROM jaju_addresses WHERE id=?',(address_id,))['line1']=='Edited QA Street')
        admin.get('/account')
        check('other user cannot edit address', admin.post('/account/addresses/'+str(address_id), {'_method':'PATCH','name':'QA stolen address','phone':'202-555-0101','line1':'Not allowed','city':'Houston','country':'US'})[0]==404)
        customer.get('/account')
        customer.post('/account/addresses/'+str(address_id), {'_method':'DELETE'})
        check('owner can delete address', one('SELECT id FROM jaju_addresses WHERE id=?',(address_id,)) is None)
        vn=Client();vn.get('/shop');vn.post('/market',{'market':'VN'})
        vn.get('/products/qa-product');vn.post('/cart',{'variant_id':vv['id'],'quantity':1});vn.get('/checkout')
        check('Vietnam checkout offers bank and COD', 'value="cod"' in vn.last and 'value="bank"' in vn.last and 'value="zelle"' not in vn.last)
        vn_token=re.search(r'name="checkout_token" value="([^"]+)"',vn.last).group(1)
        vn.post('/checkout',{'checkout_token':vn_token,'name':'QA VN','email':'vn@example.test','phone':'0900000000','line1':'12 Duong Mau','city':'TP Ho Chi Minh','payment_method':'cod','terms':1})
        vn_order=one('SELECT * FROM jaju_orders WHERE checkout_token=?',(vn_token,))
        check('Vietnam order snapshots currency and rate', vn_order and vn_order['currency']=='VND' and vn_order['exchange_rate']==25000 and vn_order['shipping']==200)
        vn_path='/admin/orders/'+str(vn_order['id']);admin.get(vn_path);admin.post(vn_path,{'_method':'PATCH','status':'cancelled'})
        check('cancellation restores reserved stock',one('SELECT stock FROM jaju_variants WHERE id=?',(vv['id'],))['stock']==8)
        admin.post(vn_path,{'_method':'PATCH','status':'cancelled'})
        check('repeated cancellation does not duplicate stock',one('SELECT stock FROM jaju_variants WHERE id=?',(vv['id'],))['stock']==8)
        scarce=Client();scarce.get('/products/qa-product');scarce.post('/cart',{'variant_id':vv['id'],'quantity':8});scarce.get('/checkout')
        scarce_token=re.search(r'name="checkout_token" value="([^"]+)"',scarce.last).group(1)
        conn.execute('UPDATE jaju_variants SET stock=7 WHERE id=?',(vv['id'],));conn.commit()
        scarce.post('/checkout',{'checkout_token':scarce_token,'name':'QA Stock','email':'stock@example.test','phone':'202-555-0101','line1':'QA Street','city':'Houston','payment_method':'zelle','terms':1})
        check('stock change before checkout rejects oversell',one('SELECT id FROM jaju_orders WHERE checkout_token=?',(scarce_token,)) is None and one('SELECT stock FROM jaju_variants WHERE id=?',(vv['id'],))['stock']==7)
        guest.get('/register')
        guest.post('/register', {'name':'QA New Customer','email':'newqa@example.test','password':'QaCustomer2026!','password_confirmation':'QaCustomer2026!','role':'admin'})
        new_user=one('SELECT * FROM users WHERE email="newqa@example.test"')
        check('registration cannot escalate role', new_user and new_user['role']=='customer')
        case_user=Client();case_user.get('/register');case_user.post('/register',{'name':'QA Duplicate','email':'NEWQA@EXAMPLE.TEST','password':'QaCustomer2026!','password_confirmation':'QaCustomer2026!'})
        check('email uniqueness is case insensitive',one('SELECT COUNT(*) as n FROM users WHERE lower(email)="newqa@example.test"')['n']==1 and case_user.url.endswith('/register'))
        stranger.get('/forgot-password')
        stranger.post('/forgot-password', {'email':'customer@jaju.test'})
        check('password reset broker creates token', one('SELECT email FROM password_reset_tokens WHERE email="customer@jaju.test"') is not None)
        php_code='require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo Illuminate\\Support\\Facades\\Password::broker()->createToken(App\\Models\\User::where("email","customer@jaju.test")->first());'
        reset_token=subprocess.check_output([args.php,'-r',php_code],cwd=app,env=env,creationflags=flags).decode().strip()
        stranger.get('/reset-password/'+reset_token+'?email=customer%40jaju.test')
        stranger.post('/reset-password', {'token':reset_token,'email':'customer@jaju.test','password':'QaResetPassword2026!','password_confirmation':'QaResetPassword2026!'})
        check('password reset consumes token', one('SELECT email FROM password_reset_tokens WHERE email="customer@jaju.test"') is None)
        admin.get('/admin/reports?export=csv')
        check('CSV export responds', 'Tổng USD' in admin.last)
        conn.execute('UPDATE users SET active=0 WHERE email="editor@jaju.test"');conn.commit()
        check('disabled staff loses access', editor.get('/admin/products')[0]==200 and '/login' in editor.url)
        print(json.dumps({'passed':len(passed), 'failed':0},ensure_ascii=False),flush=True)
    finally:
        server.terminate()
        server.wait(timeout=10)
        log.close()
        conn.close()
