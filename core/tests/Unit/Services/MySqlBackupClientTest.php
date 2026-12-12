<?php

use EvolutionCMS\Services\MySqlBackupClient;
use Symfony\Component\Process\Process;

it('uses the backup options for the schema-only privilege check', function () {
    $dump = MySqlBackupClient::process('mysqldump', 'client.cnf', 'cms', ['evo_site_content'])->getCommandLine();
    $check = MySqlBackupClient::process('mysqldump', 'client.cnf', 'cms', ['evo_site_content'], ['--no-data'])->getCommandLine();

    expect($dump)->toContain('--defaults-extra-file=client.cnf', '--single-transaction', '--skip-lock-tables', '--no-tablespaces')
        ->and(str_replace(["'--no-data' ", '"--no-data" ', '--no-data '], '', $check))->toBe($dump);
});

it('keeps the database password in the private options file and out of diagnostics', function () {
    $config = ['host' => 'localhost', 'password' => "db\"secret\nvalue"];
    $file = MySqlBackupClient::createOptionsFile($config);

    try {
        expect(file_get_contents($file))->toBe("[client]\nhost=\"localhost\"\npassword=\"db\\\"secret\\nvalue\"\n");
        expect(MySqlBackupClient::errorMessage('Account error: ' . $config['password'], $config))
            ->toBe('Database client dump failed: Account error: [redacted]');
    } finally {
        unlink($file);
    }
});

it('skips the MySQL backup check for SQLite', function () {
    expect(MySqlBackupClient::capabilityWarning(new PDO('sqlite::memory:'), []))->toBeNull();
});

it('falls back only for the dump client flush privilege failure', function () {
    expect(MySqlBackupClient::isMissingFlushPrivilege(
        "mysqldump: Couldn't execute 'FLUSH /*!40101 LOCAL */ TABLES': Access denied; you need (at least one of) the RELOAD or FLUSH_TABLES privilege(s) for this operation (1227)"
    ))->toBeTrue()
        ->and(MySqlBackupClient::isMissingFlushPrivilege("mysqldump: Couldn't execute 'FLUSH TABLES': Unknown error (1234)"))->toBeFalse()
        ->and(MySqlBackupClient::isMissingFlushPrivilege("mysqldump: Couldn't execute 'SHOW CREATE TABLE': Access denied (1227)"))->toBeFalse();
});

/** Runs mysql-backup-probe.php in its own process and decodes what it prints. */
function mySqlBackupProbe(array $arguments, bool $procOpen = true): array
{
    $process = new Process(array_merge(
        [PHP_BINARY],
        $procOpen ? [] : ['-d', 'disable_functions=proc_open'],
        [dirname(__DIR__, 2) . '/Fixtures/mysql-backup-probe.php'],
        $arguments,
    ));
    $process->mustRun();

    return json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
}

$unavailable = ['notice' => MySqlBackupClient::CHECK_UNAVAILABLE, 'detail' => ''];

it('warns and reaches update migrations when the dump process cannot start', function () use ($unavailable) {
    expect(mySqlBackupProbe(['check', 'unstartable'], false)['warning'])->toBe($unavailable)
        ->and(mySqlBackupProbe(['update', 'unstartable'], false))->toBe([
            'warnings' => [MySqlBackupClient::NOTICES[MySqlBackupClient::CHECK_UNAVAILABLE]],
            'reached_migrations' => true,
        ]);
});

it('treats a dump client that cannot be executed as an unavailable check', function () use ($unavailable) {
    expect(mySqlBackupProbe(['check', 'unstartable'])['warning'])->toBe($unavailable)
        ->and(mySqlBackupProbe(['update', 'unstartable'])['reached_migrations'])->toBeTrue();
})->skip(PHP_OS_FAMILY === 'Windows', 'Windows starts every client through cmd, which reports its own exit code.');

it('treats a dump client that times out as an unavailable check', function () use ($unavailable) {
    $result = mySqlBackupProbe(['check', 'slow', '1']);

    expect($result['warning'])->toBe($unavailable)
        ->and($result['seconds'])->toBeLessThan(10);
});

it('reaches update migrations when the check itself fails', function () {
    expect(mySqlBackupProbe(['update', 'slow', '1', 'broken-pdo']))->toBe([
        'warnings' => [MySqlBackupClient::NOTICES[MySqlBackupClient::CHECK_UNAVAILABLE]],
        'reached_migrations' => true,
    ]);
});

it('names the error of a dump client that ran and failed, apart from the flush privilege', function () {
    $denied = mySqlBackupProbe(['check', 'denied'])['warning'];

    expect($denied['notice'])->toBe(MySqlBackupClient::CHECK_UNAVAILABLE)
        ->and($denied['detail'])->toStartWith('mysqldump: Got error: 1044: Access denied')
        ->and($denied['detail'])->toEndWith(" to database 'cms' Second line")
        ->and(MySqlBackupClient::message($denied))
        ->toBe(MySqlBackupClient::NOTICES[MySqlBackupClient::CHECK_UNAVAILABLE] . ' ' . $denied['detail'])
        ->and(MySqlBackupClient::message($denied, [MySqlBackupClient::CHECK_UNAVAILABLE => 'Translated.']))
        ->toBe('Translated. ' . $denied['detail'])
        ->and(mySqlBackupProbe(['check', 'flush'])['warning'])
        ->toBe(['notice' => MySqlBackupClient::PHP_FALLBACK, 'detail' => ''])
        ->and(mySqlBackupProbe(['check', 'works'])['warning'])->toBeNull();
});

it('does not warn when no dump client is installed, as backups use the PHP exporter', function () {
    expect(mySqlBackupProbe(['check', 'none'])['warning'])->toBeNull();
});

it('hands a backup to the PHP exporter only when the client cannot start or lacks the flush privilege', function () {
    $nothing = ['result' => false, 'published' => null, 'leftovers' => []];

    expect(mySqlBackupProbe(['backup', 'flush']))->toBe($nothing)
        ->and(mySqlBackupProbe(['backup', 'works'], false))->toBe($nothing);
    if (PHP_OS_FAMILY !== 'Windows') {
        expect(mySqlBackupProbe(['backup', 'unstartable']))->toBe($nothing);
    }
});

it('fails a backup the client could not make, and publishes nothing', function () {
    $denied = mySqlBackupProbe(['backup', 'denied']);
    $empty = mySqlBackupProbe(['backup', 'empty']);

    expect($denied['result'])->toStartWith('Database client dump failed: mysqldump: Got error: 1044')
        ->and($denied['published'])->toBeNull()
        ->and($denied['leftovers'])->toBe([])
        ->and($empty['result'])->toBe('Database client dump failed:')
        ->and($empty['published'])->toBeNull();
});

it('publishes the header and the client output of a native backup', function () {
    expect(mySqlBackupProbe(['backup', 'works']))->toBe([
        'result' => true,
        'published' => "-- Header\nCREATE TABLE evo_site_content (id INT);\n",
        'leftovers' => [],
    ]);
});
