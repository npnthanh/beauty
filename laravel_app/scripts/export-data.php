<?php
/** Internal helper for export_mysql.py. Never writes to the source SQLite file. */
declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$options = getopt('', ['source:', 'mode:']);
$sourcePath = realpath($options['source'] ?? '');
if (!$sourcePath || !is_file($sourcePath)) throw new RuntimeException('Missing SQLite snapshot.');
$mode = $options['mode'] ?? 'verify';
if (!in_array($mode, ['transfer', 'verify'], true)) throw new RuntimeException('Invalid mode.');
if (config('database.default') !== 'mysql') throw new RuntimeException('This helper requires an isolated MySQL target.');

$sqlite = new PDO('sqlite:'.$sourcePath, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$sqlite->exec('PRAGMA query_only = ON');
$mysql = Illuminate\Support\Facades\DB::connection()->getPdo();
$mysql->exec("SET time_zone = '+00:00'");
$sourceTables = $sqlite->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$targetTables = $mysql->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
sort($targetTables);
if ($sourceTables !== $targetTables) throw new RuntimeException('Migration/source table sets do not match.');

$runtimeTables = ['sessions','password_reset_tokens','cache','cache_locks','jobs','job_batches','failed_jobs'];
$snapshot = [];
$checksums = [];
$counts = [];
$q = static fn (string $name): string => '`'.str_replace('`','``',$name).'`';

foreach ($sourceTables as $table) {
    $rows = $sqlite->query('SELECT * FROM '.$q($table))->fetchAll(PDO::FETCH_ASSOC);
    if (in_array($table, $runtimeTables, true) && $rows !== []) throw new RuntimeException('Runtime data was not cleared from snapshot.');
    $snapshot[$table] = $rows;
}

if ($mode === 'transfer') {
    $mysql->exec('SET FOREIGN_KEY_CHECKS=0');
    $mysql->beginTransaction();
    try {
        foreach ($sourceTables as $table) {
            $mysql->exec('DELETE FROM '.$q($table));
            if (!$snapshot[$table]) continue;
            $fields = array_keys($snapshot[$table][0]);
            $statement = $mysql->prepare('INSERT INTO '.$q($table).' ('.implode(',',array_map($q,$fields)).') VALUES ('.implode(',',array_fill(0,count($fields),'?')).')');
            foreach ($snapshot[$table] as $row) $statement->execute(array_values($row));
        }
        $mysql->commit();
    } catch (Throwable $error) {
        $mysql->rollBack();
        throw $error;
    } finally {
        $mysql->exec('SET FOREIGN_KEY_CHECKS=1');
    }
}

foreach ($sourceTables as $table) {
    $columns = $mysql->query('SHOW COLUMNS FROM '.$q($table))->fetchAll(PDO::FETCH_ASSOC);
    $types = [];
    foreach ($columns as $column) $types[$column['Field']] = $column['Type'];
    $sqliteColumns = $sqlite->query('PRAGMA table_info('.$q($table).')')->fetchAll(PDO::FETCH_ASSOC);
    if (array_column($sqliteColumns,'name') !== array_keys($types)) throw new RuntimeException('Column mismatch: '.$table);
    $normalize = static function (array $rows) use ($types): string {
        $canonical = [];
        foreach ($rows as $row) {
            $normalized = [];
            foreach ($types as $field=>$type) {
                $value = $row[$field];
                if ($value === null) $normalized[$field] = null;
                elseif (preg_match('/^(tinyint|smallint|mediumint|int|bigint|decimal|float|double|real|bit)/i',$type)) $normalized[$field] = rtrim(rtrim(sprintf('%.8F',(float)$value),'0'),'.');
                else $normalized[$field] = (string)$value;
            }
            $canonical[] = json_encode($normalized, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        }
        sort($canonical, SORT_STRING);
        return hash('sha256',implode("\n",$canonical));
    };
    $targetRows = $mysql->query('SELECT * FROM '.$q($table))->fetchAll(PDO::FETCH_ASSOC);
    $expected = $normalize($snapshot[$table]);
    if ($normalize($targetRows) !== $expected || count($targetRows) !== count($snapshot[$table])) throw new RuntimeException('Data round-trip mismatch: '.$table);
    $counts[$table] = count($targetRows);
    $checksums[$table] = $expected;
}

$foreignKeys = $mysql->query("SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC);
foreach ($foreignKeys as $fk) {
    $sql = 'SELECT COUNT(*) FROM '.$q($fk['TABLE_NAME']).' child LEFT JOIN '.$q($fk['REFERENCED_TABLE_NAME']).' parent ON child.'.$q($fk['COLUMN_NAME']).'=parent.'.$q($fk['REFERENCED_COLUMN_NAME']).' WHERE child.'.$q($fk['COLUMN_NAME']).' IS NOT NULL AND parent.'.$q($fk['REFERENCED_COLUMN_NAME']).' IS NULL';
    if ((int)$mysql->query($sql)->fetchColumn() !== 0) throw new RuntimeException('Foreign key violation: '.$fk['TABLE_NAME'].'.'.$fk['COLUMN_NAME']);
}

echo json_encode(['tables'=>count($sourceTables),'rows'=>array_sum($counts),'counts'=>$counts,'checksums'=>$checksums,'foreign_keys'=>count($foreignKeys),'foreign_key_errors'=>0,'data_matches_snapshot'=>true], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),"\n";
