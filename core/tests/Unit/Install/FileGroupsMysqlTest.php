<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\Facade;

/*
 * The file_groups migrations against a real MySQL / MariaDB server, in the default SQL mode and under
 * NO_BACKSLASH_ESCAPES. Set EVO_TEST_MYSQL=user:password@host:port; each test works in a database of
 * its own and drops it.
 */

defined('EVO_CORE_PATH') || define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');

function fileGroupsMysqlServer(): ?array
{
    $value = (string) getenv('EVO_TEST_MYSQL');
    if ($value === '' || !extension_loaded('pdo_mysql')) {
        return null;
    }
    $url = parse_url('mysql://' . $value);

    return [
        'host' => $url['host'] ?? '127.0.0.1',
        'port' => (int) ($url['port'] ?? 3306),
        'username' => urldecode($url['user'] ?? 'root'),
        'password' => urldecode($url['pass'] ?? ''),
    ];
}

/** A fresh database on the server, and Capsule plus the facades the migrations use wired to it. */
function bootFileGroupsMysql(string $engine, string $charset, string $collation, string $mode): Capsule
{
    $server = fileGroupsMysqlServer();
    $database = 'evo_fg_test_' . getmypid();
    $root = new PDO('mysql:host=' . $server['host'] . ';port=' . $server['port'], $server['username'], $server['password']);
    $root->exec("DROP DATABASE IF EXISTS `{$database}`");
    $root->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $capsule = new Capsule();
    $capsule->addConnection($server + [
        'driver' => 'mysql',
        'database' => $database,
        'prefix' => 'evo_',
        'charset' => $charset,
        'collation' => $collation,
        'engine' => $engine,
        'strict' => false,
        'modes' => $mode === '' ? ['NO_ENGINE_SUBSTITUTION'] : ['NO_ENGINE_SUBSTITUTION', $mode],
    ]);
    $capsule->setAsGlobal();
    $container = $capsule->getContainer();
    $container->instance('db', $capsule->getDatabaseManager());
    $container->bind('db.schema', fn () => $capsule->getConnection()->getSchemaBuilder());
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($container);
    class_exists('DB', false) || class_alias(\Illuminate\Support\Facades\DB::class, 'DB');

    $migrations = dirname(__DIR__, 3) . '/database/migrations/';
    class_exists('CreateFileGroupsTable', false) || require $migrations . '2026_03_29_000000_create_file_groups_table.php';
    class_exists('MakeFileGroupsFileCaseSensitive', false) || require $migrations . '2026_10_11_000000_make_file_groups_file_case_sensitive.php';
    class_exists('RestoreFileGroupsIndexes', false) || require $migrations . '2026_12_05_000000_restore_file_groups_indexes.php';

    return $capsule;
}

/** @return array{engine: string, charset: string, collation: string, length: int, indexes: array<string, string>} */
function fileGroupsMysqlState(Capsule $capsule): array
{
    $db = $capsule->getConnection();
    $column = $db->selectOne(
        'SELECT t.ENGINE AS engine, c.CHARACTER_SET_NAME AS charset, c.COLLATION_NAME AS collation, c.CHARACTER_MAXIMUM_LENGTH AS length'
        . ' FROM information_schema.COLUMNS c JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME'
        . " WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = 'evo_file_groups' AND c.COLUMN_NAME = 'file'"
    );
    $keys = [];
    foreach ($db->select('SHOW INDEX FROM `evo_file_groups`') as $row) {
        $row = array_change_key_case((array) $row, CASE_LOWER);
        $keys[$row['key_name']][(int) $row['seq_in_index']] = $row['column_name'];
        $keys[$row['key_name']][0] = (int) $row['non_unique'] === 0 ? 'unique' : 'index';
    }
    $indexes = [];
    foreach ($keys as $name => $parts) {
        ksort($parts);
        $indexes[$name] = array_shift($parts) . ' ' . implode(',', $parts);
    }
    // the server lists unique keys first
    ksort($indexes, SORT_STRING);

    return [
        'engine' => (string) $column->engine,
        'charset' => (string) $column->charset,
        'collation' => (string) $column->collation,
        'length' => (int) $column->length,
        'indexes' => $indexes,
    ];
}

function dropFileGroupsMysql(Capsule $capsule): void
{
    $db = $capsule->getConnection();
    $db->statement('DROP DATABASE IF EXISTS `' . $db->getDatabaseName() . '`');
    $db->disconnect();
    Facade::clearResolvedInstances();
}

dataset('sql modes', ['default' => '', 'NO_BACKSLASH_ESCAPES' => 'NO_BACKSLASH_ESCAPES']);

const FILE_GROUPS_FULL_INDEXES = [
    'PRIMARY' => 'unique id',
    'evo_file_groups_document_group' => 'index document_group',
    'evo_file_groups_file' => 'index file',
    'evo_file_groups_ix_fg_id' => 'unique document_group,file',
];

test('the binary collation is found in every SQL mode', function (string $mode) {
    $capsule = bootFileGroupsMysql('InnoDB', 'utf8mb4', 'utf8mb4_unicode_ci', $mode);
    $schema = require EVO_CORE_PATH . 'includes/file_groups_schema.php';
    $db = $capsule->getConnection();

    try {
        expect($schema->binaryCollation($db, 'utf8mb4'))->toBe('utf8mb4_bin')
            ->and($schema->binaryCollation($db, (string) $schema->charset($db, 'utf8')))->toEndWith('_bin')
            ->and($schema->binaryCollation($db, 'latin1'))->toBe('latin1_bin');
    } finally {
        dropFileGroupsMysql($capsule);
    }
})->with('sql modes')->skip(fn () => fileGroupsMysqlServer() === null, 'needs pdo_mysql and EVO_TEST_MYSQL=user:password@host:port');

test('an old MyISAM utf8mb3 table keeps its charset and length and becomes case-sensitive', function (string $mode) {
    $capsule = bootFileGroupsMysql('MyISAM', 'utf8', 'utf8_general_ci', $mode);
    $db = $capsule->getConnection();

    try {
        // the table as the create migration made it before it knew collations
        $db->statement("CREATE TABLE evo_file_groups (id int NOT NULL AUTO_INCREMENT PRIMARY KEY, document_group int NOT NULL DEFAULT 0,
            `file` varchar(255) NOT NULL DEFAULT '', KEY evo_file_groups_document_group (document_group), KEY evo_file_groups_file (`file`),
            UNIQUE KEY evo_file_groups_ix_fg_id (document_group, `file`)) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci");
        $db->table('file_groups')->insert(['document_group' => 1, 'file' => 'assets/files/report.txt']);

        (new MakeFileGroupsFileCaseSensitive())->up();
        (new RestoreFileGroupsIndexes())->up();
        $db->table('file_groups')->insert(['document_group' => 1, 'file' => 'assets/files/REPORT.txt']);

        $state = fileGroupsMysqlState($capsule);
        expect($state['charset'])->toBeIn(['utf8', 'utf8mb3'])
            ->and($state['collation'])->toEndWith('_bin')
            ->and($state['length'])->toBe(255)
            ->and($state['indexes'])->toBe(FILE_GROUPS_FULL_INDEXES)
            ->and($db->table('file_groups')->count())->toBe(2);
    } finally {
        dropFileGroupsMysql($capsule);
    }
})->with('sql modes')->skip(fn () => fileGroupsMysqlServer() === null, 'needs pdo_mysql and EVO_TEST_MYSQL=user:password@host:port');

test('a new table on MyISAM utf8mb4 gets a key that fits, and nothing is left to change', function (string $mode) {
    $capsule = bootFileGroupsMysql('MyISAM', 'utf8mb4', 'utf8mb4_unicode_ci', $mode);

    try {
        (new CreateFileGroupsTable())->up();
        $created = fileGroupsMysqlState($capsule);
        (new MakeFileGroupsFileCaseSensitive())->up();
        (new RestoreFileGroupsIndexes())->up();

        expect($created)->toBe([
            'engine' => 'MyISAM',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_bin',
            'length' => 249,
            'indexes' => FILE_GROUPS_FULL_INDEXES,
        ])->and(fileGroupsMysqlState($capsule))->toBe($created);
    } finally {
        dropFileGroupsMysql($capsule);
    }
})->with('sql modes')->skip(fn () => fileGroupsMysqlServer() === null, 'needs pdo_mysql and EVO_TEST_MYSQL=user:password@host:port');

test('a new table on InnoDB keeps 255 characters', function () {
    $capsule = bootFileGroupsMysql('InnoDB', 'utf8mb4', 'utf8mb4_unicode_ci', '');

    try {
        (new CreateFileGroupsTable())->up();
        $state = fileGroupsMysqlState($capsule);
        expect([$state['engine'], $state['collation'], $state['length'], $state['indexes']])
            ->toBe(['InnoDB', 'utf8mb4_bin', 255, FILE_GROUPS_FULL_INDEXES]);
    } finally {
        dropFileGroupsMysql($capsule);
    }
})->skip(fn () => fileGroupsMysqlServer() === null, 'needs pdo_mysql and EVO_TEST_MYSQL=user:password@host:port');

test('a table the MyISAM key limit left without indexes gets them back, duplicates dropped', function (string $mode) {
    $capsule = bootFileGroupsMysql('MyISAM', 'utf8mb4', 'utf8mb4_unicode_ci', $mode);
    $db = $capsule->getConnection();

    try {
        // what a failed create left: the table, no indexes, and rows the unique key would have refused
        $db->statement("CREATE TABLE evo_file_groups (id int NOT NULL AUTO_INCREMENT PRIMARY KEY, document_group int NOT NULL DEFAULT 0,
            `file` varchar(255) NOT NULL DEFAULT '') ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $db->table('file_groups')->insert([
            ['document_group' => 1, 'file' => 'assets/files/report.txt'],
            ['document_group' => 1, 'file' => 'assets/files/report.txt'],
            ['document_group' => 1, 'file' => 'assets/files/REPORT.txt'],
            ['document_group' => 2, 'file' => 'assets/files/report.txt'],
        ]);

        (new MakeFileGroupsFileCaseSensitive())->up();
        (new RestoreFileGroupsIndexes())->up();
        (new RestoreFileGroupsIndexes())->up();

        $state = fileGroupsMysqlState($capsule);
        expect([$state['collation'], $state['length'], $state['indexes']])
            ->toBe(['utf8mb4_bin', 249, FILE_GROUPS_FULL_INDEXES])
            ->and($db->table('file_groups')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all())->toBe([1, 3, 4]);
    } finally {
        dropFileGroupsMysql($capsule);
    }
})->with('sql modes')->skip(fn () => fileGroupsMysqlServer() === null, 'needs pdo_mysql and EVO_TEST_MYSQL=user:password@host:port');

test('a stored path longer than the key allows is kept, and only the group index comes back', function () {
    $capsule = bootFileGroupsMysql('MyISAM', 'utf8mb4', 'utf8mb4_unicode_ci', '');
    $db = $capsule->getConnection();

    try {
        $db->statement("CREATE TABLE evo_file_groups (id int NOT NULL AUTO_INCREMENT PRIMARY KEY, document_group int NOT NULL DEFAULT 0,
            `file` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '') ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $long = 'assets/files/' . str_repeat('a', 240);
        $db->table('file_groups')->insert(['document_group' => 1, 'file' => $long]);

        (new RestoreFileGroupsIndexes())->up();

        $state = fileGroupsMysqlState($capsule);
        expect([$state['length'], $state['indexes']])
            ->toBe([255, ['PRIMARY' => 'unique id', 'evo_file_groups_document_group' => 'index document_group']])
            ->and($db->table('file_groups')->value('file'))->toBe($long);
    } finally {
        dropFileGroupsMysql($capsule);
    }
})->skip(fn () => fileGroupsMysqlServer() === null, 'needs pdo_mysql and EVO_TEST_MYSQL=user:password@host:port');
