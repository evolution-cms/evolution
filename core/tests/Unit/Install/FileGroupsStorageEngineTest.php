<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Facade;

defined('EVO_CORE_PATH') || define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');

afterEach(function () {
    Facade::clearResolvedInstances();
});

function fileGroupsSchema(): object
{
    return require dirname(__DIR__, 3) . '/includes/file_groups_schema.php';
}

/** A MySQL connection that answers information_schema queries from a table, without a server. */
function fakeMysqlConnection(array $config, array $answers): Connection
{
    return new class (new PDO('sqlite::memory:'), '', '', $config, $answers) extends Connection {
        public function __construct($pdo, $database, $prefix, array $config, private array $answers)
        {
            parent::__construct($pdo, $database, $prefix, $config);
        }

        public function getDriverName()
        {
            return 'mysql';
        }

        public function selectOne($query, $bindings = [], $useReadPdo = true)
        {
            foreach ($this->answers as $needle => $answer) {
                if (str_contains($query, $needle)) {
                    $answer = is_callable($answer) ? $answer($bindings) : $answer;

                    return $answer === null ? null : (object) $answer;
                }
            }

            return null;
        }
    };
}

function bootFileGroupsSqlite(): Capsule
{
    $capsule = new Capsule();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => 'evo_']);
    $capsule->setAsGlobal();
    $container = $capsule->getContainer();
    $container->instance('db', $capsule->getDatabaseManager());
    $container->bind('db.schema', fn () => $capsule->getConnection()->getSchemaBuilder());
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($container);
    class_exists('DB', false) || class_alias(\Illuminate\Support\Facades\DB::class, 'DB');

    return $capsule;
}

test('the unique key of file_groups fits the key limit of the storage engine', function () {
    $schema = fileGroupsSchema();

    // MyISAM allows 1000 bytes: 4 for document_group, 996 for the path
    expect($schema->fittingLength($schema->keyLimit('MyISAM'), 4))->toBe(249)
        ->and($schema->fittingLength($schema->keyLimit('myisam'), 3))->toBe(255)
        ->and($schema->fittingLength($schema->keyLimit('MyISAM'), 1))->toBe(255)
        ->and($schema->fittingLength($schema->keyLimit('InnoDB'), 4))->toBe(255)
        // an engine the migrations do not know gets the smaller limit
        ->and($schema->keyLimit('Aria'))->toBe(1000);
});

test('a new table takes the engine and charset of the connection, else the server defaults', function () {
    $schema = fileGroupsSchema();
    $charsets = ['information_schema.CHARACTER_SETS WHERE' => fn ($bindings) => in_array($bindings[0], ['utf8mb3', 'utf8mb4'], true)
        ? ['charset' => $bindings[0], 'bytes' => $bindings[0] === 'utf8mb3' ? 3 : 4]
        : null];

    $configured = fakeMysqlConnection(['engine' => 'InnoDB ROW_FORMAT=DYNAMIC', 'charset' => 'utf8'], $charsets);
    expect($schema->newTableEngine($configured))->toBe('InnoDB')
        // MySQL 8.0.30+ lists utf8 only as utf8mb3
        ->and($schema->newTableCharset($configured))->toBe('utf8mb3')
        ->and($schema->bytesPerCharacter($configured, 'utf8mb3'))->toBe(3);

    $defaults = fakeMysqlConnection(['engine' => null, 'charset' => ''], $charsets + [
        '@@default_storage_engine' => ['engine' => 'MyISAM'],
        '@@character_set_database' => ['charset' => 'utf8mb4'],
    ]);
    expect($schema->newTableEngine($defaults))->toBe('MyISAM')
        ->and($schema->newTableCharset($defaults))->toBe('utf8mb4')
        ->and($schema->bytesPerCharacter($defaults, 'unknown'))->toBe(4);
});

test('the binary collation is the one the server names for the charset', function () {
    $schema = fileGroupsSchema();
    $connection = fakeMysqlConnection([], [
        'information_schema.COLLATIONS' => fn ($bindings) => ['collation' => $bindings[0] === 'utf8' ? 'utf8_bin' : $bindings[0] . '_bin'],
    ]);

    expect($schema->binaryCollation($connection, 'utf8'))->toBe('utf8_bin')
        ->and($schema->binaryCollation($connection, 'utf8mb4'))->toBe('utf8mb4_bin');
});

test('changing the file column keeps its charset and length', function () {
    $schema = fileGroupsSchema();

    // utf8mb3 -> utf8mb4 would widen the indexed column past the MyISAM key limit (error 1071)
    expect($schema->modifyFileStatement('evo_file_groups', 'utf8mb3', 'utf8mb3_bin', 255))
        ->toBe("ALTER TABLE `evo_file_groups` MODIFY `file` VARCHAR(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_bin NOT NULL DEFAULT ''")
        ->and($schema->modifyFileStatement('evo_file_groups', 'utf8mb4', 'utf8mb4_bin', 249))
        ->toContain('VARCHAR(249) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin');

    expect(fn () => $schema->modifyFileStatement('file_groups', 'utf8mb4; DROP', 'utf8mb4_bin', 255))
        ->toThrow(InvalidArgumentException::class);
});

test('the file_groups migrations read the column instead of assuming utf8mb4 or 255', function () {
    $migrations = dirname(__DIR__, 3) . '/database/migrations/';
    $caseSensitive = (string) file_get_contents($migrations . '2026_10_11_000000_make_file_groups_file_case_sensitive.php');
    $create = (string) file_get_contents($migrations . '2026_03_29_000000_create_file_groups_table.php');

    expect($caseSensitive)->toContain('CHARACTER_SET_NAME AS charset')
        ->and($caseSensitive)->toContain('CHARACTER_MAXIMUM_LENGTH AS length')
        ->and($caseSensitive)->not->toContain('CHARACTER SET utf8mb4')
        // a LIKE with an escaped underscore matches nothing under NO_BACKSLASH_ESCAPES
        ->and((string) file_get_contents(dirname(__DIR__, 3) . '/includes/file_groups_schema.php'))->not->toContain('COLLATION_NAME LIKE')
        ->and($create)->toContain('fittingLength(')
        ->and($create)->toContain('->collation($collation)')
        // the installer runs its own copy of the create migration
        ->and((string) file_get_contents(dirname(__DIR__, 4) . '/install/stubs/migrations/2026_03_29_000000_create_file_groups_table.php'))
        ->toBe($create);
});

test('the file_groups migrations build the table on sqlite and leave it alone afterwards', function () {
    $capsule = bootFileGroupsSqlite();
    $migrations = dirname(__DIR__, 3) . '/database/migrations/';
    class_exists('CreateFileGroupsTable', false) || require $migrations . '2026_03_29_000000_create_file_groups_table.php';
    class_exists('MakeFileGroupsFileCaseSensitive', false) || require $migrations . '2026_10_11_000000_make_file_groups_file_case_sensitive.php';
    class_exists('RestoreFileGroupsIndexes', false) || require $migrations . '2026_12_05_000000_restore_file_groups_indexes.php';

    (new CreateFileGroupsTable())->up();
    (new MakeFileGroupsFileCaseSensitive())->up();
    (new RestoreFileGroupsIndexes())->up();
    (new RestoreFileGroupsIndexes())->up();

    $indexes = [];
    foreach ($capsule->getConnection()->getSchemaBuilder()->getIndexes('file_groups') as $index) {
        $indexes[$index['name']] = [$index['columns'], $index['unique']];
    }
    expect($indexes['evo_file_groups_ix_fg_id'] ?? null)->toBe([['document_group', 'file'], true])
        ->and($indexes['evo_file_groups_file'] ?? null)->toBe([['file'], false])
        ->and($indexes['evo_file_groups_document_group'] ?? null)->toBe([['document_group'], false])
        ->and($indexes)->toHaveCount(4);

    $capsule->getConnection()->table('file_groups')->insert([
        ['document_group' => 1, 'file' => 'assets/files/report.txt'],
        ['document_group' => 1, 'file' => 'assets/files/REPORT.txt'],
    ]);
    expect($capsule->getConnection()->table('file_groups')->count())->toBe(2);
    $capsule->getConnection()->disconnect();
});
