<?php

/*
 * Makes a backup through DatabaseBackupArchive with a dump client on PATH that cannot start, so the PHP
 * exporter writes it, then restores the archive with the backup manager's importer: into an empty
 * database, and over the source after its rows were damaged. Prints JSON: the backend, the archive
 * name, and for each restore the tables whose schema or rows differ from the source.
 *
 * argv: base64 JSON {host, port, username, password, source, target}: two database names this run drops
 *       and creates.
 */

use EvolutionCMS\Database;
use EvolutionCMS\Services\DatabaseBackupArchive;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;

[, $payload] = $argv;
$options = json_decode(base64_decode($payload), true, 512, JSON_THROW_ON_ERROR);
$root = dirname(__DIR__, 3);

$work = tempnam(sys_get_temp_dir(), 'evo-restore-');
unlink($work);
mkdir($work . '/bin', 0700, true);
define('EVO_BASE_PATH', $work . '/');

require $root . '/core/vendor/autoload.php';
require $root . '/core/functions/actions/bkmanager.php';

function is_cli()
{
    return true;
}

final class RestoreStubEvo
{
    public Database $db;
    private array $config = ['site_name' => 'Restore "check"', 'snapshot_path' => ''];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function getDatabase(): Database
    {
        return $this->db;
    }

    public function getConfig($key = '', $default = '')
    {
        return $this->config[$key] ?? $default;
    }

    public function setConfig($key, $value): void
    {
        $this->config[$key] = $value;
    }

    public function getVersionData(): array
    {
        return ['version' => '3.5.0-restore'];
    }

    public function getPhpCompat(): object
    {
        return new class {
            public function entities($value): string
            {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        };
    }

    public function toDateFormat($timestamp): string
    {
        return date('d-m-Y H:i:s', (int) $timestamp);
    }

    public function getLockedElements(): array
    {
        return [];
    }

    public function clearCache(): void
    {
    }

    public function getService($name): object
    {
        return new class {
            public function messageQuit($message): never
            {
                throw new RuntimeException((string) $message);
            }
        };
    }
}

function evo(): RestoreStubEvo
{
    return $GLOBALS['restoreEvo'];
}

function evolutionCMS(): RestoreStubEvo
{
    return evo();
}

$server = new PDO('mysql:host=' . $options['host'] . ';port=' . $options['port'], $options['username'], $options['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach ([$options['source'], $options['target']] as $name) {
    $server->exec("DROP DATABASE IF EXISTS `{$name}`");
    $server->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}

/** The database API of a site whose connection points at the given database. */
function restoreUse(string $database, array $options): Database
{
    $db = new Database();
    $db->addConnection([
        'driver' => 'mysql', 'host' => $options['host'], 'port' => $options['port'], 'database' => $database,
        'username' => $options['username'], 'password' => $options['password'], 'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci', 'prefix' => 'evo_', 'strict' => false,
    ]);
    $db->setAsGlobal();
    $container = new Container();
    $container->instance('db', $db->getDatabaseManager());
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($container);
    Cache::swap(new Repository(new ArrayStore()));
    $GLOBALS['restoreEvo'] = new RestoreStubEvo($db);

    return $db;
}

/**
 * Columns, indexes, engine and collation from information_schema (SHOW CREATE TABLE spells a column
 * charset differently once a dump names it), and every row in key order.
 */
function restoreSnapshot(PDO $pdo): array
{
    $tables = [];
    $schema = static function (string $sql, string $table) use ($pdo): array {
        $statement = $pdo->prepare($sql);
        $statement->execute([$table]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    };
    foreach ($pdo->query("SHOW TABLES LIKE 'evo\\_%'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $tables[$table] = [
            'schema' => [
                $schema('SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', $table),
                $schema('SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, CHARACTER_SET_NAME, COLLATION_NAME, EXTRA'
                    . ' FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION', $table),
                $schema('SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME FROM information_schema.STATISTICS'
                    . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX', $table),
            ],
            'rows' => $pdo->query("SELECT * FROM `{$table}` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC),
        ];
    }
    ksort($tables);

    return $tables;
}

/** What differs, by table: its presence, its schema or its first row that differs. */
function restoreDifferences(array $expected, array $actual): array
{
    $differences = [];
    foreach (array_unique(array_merge(array_keys($expected), array_keys($actual))) as $table) {
        if (!isset($expected[$table], $actual[$table])) {
            $differences[$table] = isset($actual[$table]) ? 'unexpected' : 'missing';
        } elseif ($expected[$table]['schema'] !== $actual[$table]['schema']) {
            $differences[$table] = ['schema' => [$expected[$table]['schema'], $actual[$table]['schema']]];
        } elseif ($expected[$table]['rows'] !== $actual[$table]['rows']) {
            $index = 0;
            while (($expected[$table]['rows'][$index] ?? null) === ($actual[$table]['rows'][$index] ?? null)) {
                $index++;
            }
            $differences[$table] = ['row' => [$expected[$table]['rows'][$index] ?? null, $actual[$table]['rows'][$index] ?? null]];
        }
    }
    ksort($differences);

    return $differences;
}

if (class_exists(DB::class) && !class_exists('DB', false)) {
    class_alias(DB::class, 'DB');
}

// The client is found, as a native dump would be, and cannot start.
file_put_contents($work . '/bin/mysqldump', "#!/nonexistent/interpreter\n");
chmod($work . '/bin/mysqldump', 0755);
putenv('PATH=' . $work . '/bin');

try {
    $source = restoreUse($options['source'], $options);
    $pdo = DB::connection()->getPdo();
    $pdo->exec("CREATE TABLE evo_system_settings (setting_name VARCHAR(50) NOT NULL PRIMARY KEY, setting_value TEXT)");
    $pdo->exec("CREATE TABLE evo_site_content (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        pagetitle VARCHAR(255) NOT NULL DEFAULT '',
        content MEDIUMTEXT,
        published TINYINT(1) NOT NULL DEFAULT 0,
        price DECIMAL(10,2) NULL,
        deletedon INT NULL,
        KEY published (published)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE evo_empty_log (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, message TEXT NOT NULL)");
    // Outside the prefix, so neither exported nor restored.
    $pdo->exec("CREATE TABLE other_table (id INT)");

    $pdo->exec("INSERT INTO evo_system_settings VALUES ('site_url', 'https://example.test/'), ('rb_base_dir', '/var/www/assets/'), ('site_name', 'It''s; \"quoted\"')");
    $insert = $pdo->prepare('INSERT INTO evo_site_content (pagetitle, content, published, price, deletedon) VALUES (?, ?, ?, ?, ?)');
    $samples = [
        ["Quotes ' \" and \\ backslash", "Line one\nLine two\r\nWindows line; and a semicolon;\n-- not a comment\n/* not a comment */", 1, '19.90', null],
        ['Unicode Привіт 日本 😀', '<p class="x">HTML &amp; entities</p>', 0, null, 1700000000],
        ['@EVAL return \'a;b\';', "INSERT INTO evo_site_content VALUES (1);\n", 1, '0.00', null],
        ['Empty content', '', 0, '-5.50', 0],
        ['Null content', null, 1, null, null],
    ];
    foreach ($samples as $row) {
        $insert->execute($row);
    }
    // Enough rows for the exporter to split its INSERT statements.
    for ($index = 1; $index <= 400; $index++) {
        $insert->execute(["Page {$index}", str_repeat("Body {$index} ", 30), $index % 2, $index . '.25', null]);
    }
    $original = restoreSnapshot($pdo);

    $snapshot = (new DatabaseBackupArchive($work . '/'))->create('Restore check');

    $restored = [];
    $target = restoreUse($options['target'], $options);
    $targetPdo = DB::connection()->getPdo();
    // An empty database has no settings for import_sql() to keep, so this restore runs the same
    // statements as it does, one by one, through the same splitter.
    DatabaseBackupArchive::restore($snapshot['path'], static function (string $sql) use ($target): void {
        foreach (import_sql_split_statements(file_get_contents($sql)) as $statement) {
            $statement = trim($statement, "\r\n; ");
            if ($statement !== '') {
                $target->query($statement);
            }
        }
    });
    $restored['empty database'] = restoreDifferences($original, restoreSnapshot($targetPdo));

    $source = restoreUse($options['source'], $options);
    $pdo = DB::connection()->getPdo();
    $pdo->exec("UPDATE evo_site_content SET pagetitle = 'damaged' WHERE id < 100");
    $pdo->exec('DELETE FROM evo_site_content WHERE id > 300');
    $pdo->exec('DROP TABLE evo_empty_log');
    DatabaseBackupArchive::restore($snapshot['path'], static function (string $sql): void {
        import_sql_from_file($sql);
    });
    $restored['over the source'] = restoreDifferences($original, restoreSnapshot($pdo));

    echo json_encode([
        'backend' => $snapshot['metrics']['backend'],
        'archive' => str_ends_with($snapshot['filename'], '.sql.gz'),
        'tables' => array_keys($original),
        'rows' => count($original['evo_site_content']['rows']),
        'differences' => $restored,
    ]);
} finally {
    foreach ([$options['source'], $options['target']] as $name) {
        $server->exec("DROP DATABASE IF EXISTS `{$name}`");
    }
    (new Illuminate\Filesystem\Filesystem())->deleteDirectory($work);
}
