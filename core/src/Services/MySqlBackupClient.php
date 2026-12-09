<?php namespace EvolutionCMS\Services;

use PDO;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

final class MySqlBackupClient
{
    public static function find(): ?string
    {
        $finder = new ExecutableFinder();

        return $finder->find('mariadb-dump') ?: $finder->find('mysqldump');
    }

    public const PHP_FALLBACK_NOTICE = 'The MySQL dump client requires RELOAD or FLUSH_TABLES. Backups will use the built-in PHP exporter.';

    public static function checkConfiguredPrivileges(): bool
    {
        $connection = \DB::connection();

        return !in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
            || self::checkPrivileges($connection->getPdo(), $connection->getConfig());
    }

    public static function checkPrivileges(PDO $pdo, array $config): bool
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql' || !($binary = self::find())) {
            return true;
        }

        $database = (string) $config['database'];
        $options = ['--no-data'];
        $pattern = $pdo->quote(($config['prefix'] ?? '') . '%');
        $tables = $pdo->query("SHOW TABLE STATUS LIKE {$pattern}")->fetchAll(PDO::FETCH_COLUMN);
        if ($tables === []) {
            // An empty install still needs to start a dump without selecting unrelated tables.
            foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $options[] = '--ignore-table=' . $database . '.' . $table;
            }
        }

        $credentials = self::createOptionsFile($config);
        try {
            $process = self::process($binary, $credentials, $database, $tables, $options);
            $process->setTimeout(15);
            $process->run(static function (string $type) use ($process): void {
                if ($type === Process::OUT) {
                    $process->clearOutput();
                }
            });
            if (!$process->isSuccessful()) {
                $error = $process->getErrorOutput();
                if (self::isMissingFlushPrivilege($error)) {
                    return false;
                }
                throw new RuntimeException(self::errorMessage($error, $config));
            }

            return true;
        } finally {
            unlink($credentials);
        }
    }

    public static function isMissingFlushPrivilege(string $error): bool
    {
        return preg_match('/Couldn\x27t execute [^\r\n]*\bFLUSH\b[^\r\n]*\b(?:RELOAD|FLUSH_TABLES)\b[^\r\n]*\(1227\)/i', $error) === 1;
    }

    public static function process(string $binary, string $credentials, string $database, array $tables, array $options = []): Process
    {
        return new Process([
            $binary, '--defaults-extra-file=' . $credentials, '--single-transaction', '--quick',
            '--skip-lock-tables', '--skip-add-locks', '--skip-disable-keys', '--skip-comments', '--skip-triggers',
            '--hex-blob', '--default-character-set=utf8mb4', '--no-tablespaces', ...$options, '--', $database,
            ...array_values($tables),
        ]);
    }

    public static function createOptionsFile(array $config): string
    {
        $file = tempnam(sys_get_temp_dir(), 'evo-db-');
        if ($file === false) {
            throw new RuntimeException('Unable to create private database client options.');
        }
        try {
            if (!chmod($file, 0600)) {
                throw new RuntimeException('Unable to protect database client options.');
            }
            $options = ['[client]'];
            foreach (['host' => 'host', 'port' => 'port', 'unix_socket' => 'socket', 'username' => 'user', 'password' => 'password'] as $key => $option) {
                if (!isset($config[$key]) || $config[$key] === '') {
                    continue;
                }
                $value = addcslashes((string) $config[$key], "\\\"\n\r");
                $options[] = $option . '="' . $value . '"';
            }
            if (file_put_contents($file, implode("\n", $options) . "\n") === false) {
                throw new RuntimeException('Unable to write database client options.');
            }

            return $file;
        } catch (Throwable $exception) {
            unlink($file);
            throw $exception;
        }
    }

    public static function errorMessage(string $error, array $config): string
    {
        $error = str_replace((string) ($config['password'] ?? ''), '[redacted]', $error);

        return 'Database client dump failed: ' . trim($error);
    }
}
