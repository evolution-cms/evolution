<?php

use EvolutionCMS\Services\MySqlBackupClient;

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
    expect(MySqlBackupClient::checkPrivileges(new PDO('sqlite::memory:'), []))->toBeTrue();
});

it('falls back only for the dump client flush privilege failure', function () {
    expect(MySqlBackupClient::isMissingFlushPrivilege(
        "mysqldump: Couldn't execute 'FLUSH /*!40101 LOCAL */ TABLES': Access denied; you need (at least one of) the RELOAD or FLUSH_TABLES privilege(s) for this operation (1227)"
    ))->toBeTrue()
        ->and(MySqlBackupClient::isMissingFlushPrivilege("mysqldump: Couldn't execute 'FLUSH TABLES': Unknown error (1234)"))->toBeFalse()
        ->and(MySqlBackupClient::isMissingFlushPrivilege("mysqldump: Couldn't execute 'SHOW CREATE TABLE': Access denied (1227)"))->toBeFalse();
});
