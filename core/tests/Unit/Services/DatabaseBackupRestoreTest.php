<?php

/*
|--------------------------------------------------------------------------
| A backup the PHP exporter makes is restored as it was
|--------------------------------------------------------------------------
|
| Runs only when EVO_TEST_MYSQL_HOST is set (EVO_TEST_MYSQL_PORT, _USER, _PASSWORD; _DATABASE, default
| evo_test, names the two databases the run drops and creates: <name>_backup_source and
| <name>_backup_restore, so the account needs CREATE and DROP).
|
*/

it('restores a PHP-exported archive into an empty database and over the damaged source', function () {
    $database = getenv('EVO_TEST_MYSQL_DATABASE') ?: 'evo_test';
    $output = evoRunPhp(dirname(__DIR__, 2) . '/Fixtures/mysql-backup-restore.php', [base64_encode(json_encode([
        'host' => getenv('EVO_TEST_MYSQL_HOST'),
        'port' => (int) (getenv('EVO_TEST_MYSQL_PORT') ?: 3306),
        'username' => getenv('EVO_TEST_MYSQL_USER') ?: 'root',
        'password' => (string) getenv('EVO_TEST_MYSQL_PASSWORD'),
        'source' => $database . '_backup_source',
        'target' => $database . '_backup_restore',
    ]))]);
    $result = json_decode($output, true);

    expect($result)->toBeArray($output)
        ->and($result)->toBe([
            'backend' => 'php',
            'archive' => true,
            'tables' => ['evo_empty_log', 'evo_site_content', 'evo_system_settings'],
            'rows' => 405,
            'differences' => ['empty database' => [], 'over the source' => []],
        ]);
})->skip((string) getenv('EVO_TEST_MYSQL_HOST') === '' || PHP_OS_FAMILY === 'Windows',
    'Needs EVO_TEST_MYSQL_HOST, and POSIX for the dump client stub that cannot start.');
