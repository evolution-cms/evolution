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

    /** Seconds the schema-only check may take before it counts as unavailable. */
    public const CHECK_TIMEOUT = 15;

    public const CHECK_UNAVAILABLE = 'database_backup_check_failed';
    public const PHP_FALLBACK = 'database_backup_php_fallback';

    public const NOTICES = [
        self::CHECK_UNAVAILABLE => 'The MySQL dump capability check could not complete. Setup will continue. Check that the dump client can start and connect to the database.',
        self::PHP_FALLBACK => 'The MySQL dump client requires RELOAD or FLUSH_TABLES. Backups will use the built-in PHP exporter.',
    ];

    /**
     * The check for the configured connection. It never throws: a failure of its own is reported as unavailable.
     *
     * @return array{notice: string, detail: string}|null
     */
    public static function configuredCapabilityWarning(float $timeout = self::CHECK_TIMEOUT): ?array
    {
        try {
            $connection = \DB::connection();

            return in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
                ? self::capabilityWarning($connection->getPdo(), $connection->getConfig(), $timeout)
                : null;
        } catch (Throwable) {
            return self::warning(self::CHECK_UNAVAILABLE);
        }
    }

    /**
     * Run the dump client schema-only, as a backup would, and say what backups can expect.
     *
     * Null when native dumps work, or when no client is installed and backups use the PHP exporter.
     * PHP_FALLBACK when the account lacks the FLUSH privilege, as backups then use the PHP exporter.
     * CHECK_UNAVAILABLE, advisory only, when the client could not start, timed out or the check itself
     * failed; when the client ran and failed otherwise, its error is the detail, as a native backup would fail too.
     *
     * @return array{notice: string, detail: string}|null
     */
    public static function capabilityWarning(PDO $pdo, array $config, float $timeout = self::CHECK_TIMEOUT): ?array
    {
        $credentials = null;
        try {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
                return null;
            }
            $binary = self::find();
            if ($binary === null) {
                return null;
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
            $process = self::process($binary, $credentials, $database, $tables, $options);
            $process->setTimeout($timeout);
            $process->run(static function (string $type) use ($process): void {
                if ($type === Process::OUT) {
                    $process->clearOutput();
                }
            });
            if ($process->isSuccessful()) {
                return null;
            }
            if (self::didNotStart($process)) {
                return self::warning(self::CHECK_UNAVAILABLE);
            }

            $error = $process->getErrorOutput();

            return self::isMissingFlushPrivilege($error)
                ? self::warning(self::PHP_FALLBACK)
                : self::warning(self::CHECK_UNAVAILABLE, self::summary(self::redact($error, $config)));
        } catch (Throwable) {
            // PDO already answered, so a client that cannot start or times out must not stop setup or an update.
            return self::warning(self::CHECK_UNAVAILABLE);
        } finally {
            if ($credentials !== null && is_file($credentials)) {
                unlink($credentials);
            }
        }
    }

    /**
     * The text of a warning, in the given language.
     *
     * @param array{notice: string, detail: string} $warning
     * @param array<string, string> $notices Language strings by notice key, such as the installer's $_lang.
     */
    public static function message(array $warning, array $notices = self::NOTICES): string
    {
        return trim(($notices[$warning['notice']] ?? self::NOTICES[$warning['notice']]) . ' ' . $warning['detail']);
    }

    /**
     * A client that never ran: the shell's "cannot execute" and "not found" codes, which mysqldump does not use.
     */
    public static function didNotStart(Process $process): bool
    {
        return in_array($process->getExitCode(), [126, 127], true);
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
        return rtrim('Database client dump failed: ' . self::redact($error, $config));
    }

    private static function redact(string $error, array $config): string
    {
        $password = (string) ($config['password'] ?? '');

        return trim($password === '' ? $error : str_replace($password, '[redacted]', $error));
    }

    /** One line of bounded length, to follow a notice in installer and console output. */
    private static function summary(string $error): string
    {
        return mb_strimwidth((string) preg_replace('/\s+/u', ' ', $error), 0, 500, '...');
    }

    /** @return array{notice: string, detail: string} */
    private static function warning(string $notice, string $detail = ''): array
    {
        return ['notice' => $notice, 'detail' => $detail];
    }
}
