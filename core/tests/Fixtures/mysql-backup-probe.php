<?php

/*
 * Puts a stub dump client alone on PATH and, against a healthy PDO stub, runs one of:
 *   check   MySqlBackupClient::capabilityWarning() with the given timeout;
 *   update  the Artisan update finish steps, up to the migrations;
 *   backup  DatabaseBackupArchive::writeMySqlSnapshot() into a fresh directory.
 * Prints the outcome as JSON. Run by MySqlBackupClientTest, some cases with proc_open disabled.
 *
 * argv: action, client (none, unstartable, slow, denied, flush, empty, works), timeout in seconds,
 *       "broken-pdo" for a PDO whose queries fail without throwing.
 */

use EvolutionCMS\Console\SiteUpdateCommand;
use EvolutionCMS\Services\DatabaseBackupArchive;
use EvolutionCMS\Services\MySqlBackupClient;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

[, $action, $client] = $argv;
$timeout = (float) ($argv[3] ?? MySqlBackupClient::CHECK_TIMEOUT);
$brokenPdo = ($argv[4] ?? '') === 'broken-pdo';

$pdo = new class ('sqlite::memory:', $brokenPdo) extends PDO {
    public function __construct(string $dsn, private bool $broken)
    {
        parent::__construct($dsn);
        if ($broken) {
            $this->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
        }
    }

    public function getAttribute(int $attribute): mixed
    {
        return $attribute === PDO::ATTR_DRIVER_NAME ? 'mysql' : parent::getAttribute($attribute);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        if ($this->broken) {
            return false;
        }

        return parent::query(str_starts_with($query, 'SHOW TABLE STATUS') ? "SELECT 'evo_site_content'" : $query);
    }
};
if ($pdo->getAttribute(PDO::ATTR_SERVER_VERSION) === '') {
    throw new RuntimeException('The PDO stub must be connected.');
}

$windows = PHP_OS_FAMILY === 'Windows';
$scripts = [
    'unstartable' => $windows ? '' : "#!/nonexistent/interpreter\n",
    // PATH holds only the stub, so it sleeps through the PHP binary.
    'slow' => $windows
        ? '@"' . PHP_BINARY . "\" -r \"sleep(30);\"\r\n"
        : "#!/bin/sh\nexec '" . PHP_BINARY . "' -r 'sleep(30);'\n",
    'denied' => $windows
        ? "@echo mysqldump: Got error: 1044: Access denied for user 'evo'@'%%' to database 'cms' 1>&2\r\n@echo Second line 1>&2\r\n@exit /b 2\r\n"
        : "#!/bin/sh\necho \"mysqldump: Got error: 1044: Access denied for user 'evo'@'%' to database 'cms'\" >&2\necho 'Second line' >&2\nexit 2\n",
    'flush' => $windows
        ? "@echo mysqldump: Couldn't execute 'FLUSH /*!40101 LOCAL */ TABLES': Access denied; you need (at least one of) the RELOAD or FLUSH_TABLES privilege(s) for this operation (1227) 1>&2\r\n@exit /b 2\r\n"
        : "#!/bin/sh\necho \"mysqldump: Couldn't execute 'FLUSH /*!40101 LOCAL */ TABLES': Access denied; you need (at least one of) the RELOAD or FLUSH_TABLES privilege(s) for this operation (1227)\" >&2\nexit 2\n",
    'empty' => $windows ? "@exit /b 0\r\n" : "#!/bin/sh\nexit 0\n",
    'works' => $windows ? "@echo CREATE TABLE evo_site_content (id INT);\r\n" : "#!/bin/sh\necho 'CREATE TABLE evo_site_content (id INT);'\n",
];

$directory = tempnam(sys_get_temp_dir(), 'evo-dump-');
unlink($directory);
mkdir($directory);
$binary = null;
if ($client !== 'none') {
    // An empty .EXE is found on Windows, and cannot run there.
    $binary = $directory . DIRECTORY_SEPARATOR . 'mysqldump' . ($windows ? ($scripts[$client] === '' ? '.EXE' : '.BAT') : '');
    file_put_contents($binary, $scripts[$client]);
    chmod($binary, 0755);
}
// Windows also keeps System32, where taskkill stops a client that timed out.
putenv('PATH=' . $directory . ($windows ? PATH_SEPARATOR . getenv('SystemRoot') . '\\System32' : ''));
if ($windows) {
    putenv('PATHEXT=.EXE;.BAT');
}

try {
    if (MySqlBackupClient::find() !== $binary) {
        throw new RuntimeException('Only the stub dump client may be found.');
    }
    $config = ['database' => 'cms', 'prefix' => 'evo_', 'password' => 'db-secret'];
    $started = microtime(true);

    if ($action === 'check') {
        $warning = MySqlBackupClient::capabilityWarning($pdo, $config, $timeout);
        echo json_encode(['warning' => $warning, 'seconds' => microtime(true) - $started]);
    } elseif ($action === 'update') {
        class_alias(DB::class, 'DB');
        DB::swap(new class ($pdo, $config) {
            public function __construct(private PDO $pdo, private array $config) {}
            public function connection(): self { return $this; }
            public function getDriverName(): string { return 'mysql'; }
            public function getPdo(): PDO { return $this->pdo; }
            public function getConfig(): array { return $this->config; }
        });

        $command = new class extends SiteUpdateCommand {
            public array $warnings = [];

            public function warn($string, $verbosity = null)
            {
                $this->warnings[] = $string;
            }

            protected function runCoreMigrations(): void
            {
                throw new UnderflowException('Reached migrations');
            }
        };

        $reached = false;
        try {
            (new ReflectionMethod($command, 'runFinishSteps'))->invoke($command);
        } catch (UnderflowException) {
            $reached = true;
        }
        echo json_encode(['warnings' => $command->warnings, 'reached_migrations' => $reached]);
    } elseif ($action === 'backup') {
        $archive = new class ($directory) extends DatabaseBackupArchive {
            public function write(string $binary, array $config, string $target): bool
            {
                return $this->writeMySqlSnapshot($binary, $config, 'cms', ['evo_site_content'], $target, "-- Header\n", 0);
            }
        };
        $target = $directory . DIRECTORY_SEPARATOR . 'snapshot.sql';
        try {
            $result = $archive->write((string) $binary, $config, $target);
        } catch (RuntimeException $exception) {
            $result = $exception->getMessage();
        }
        echo json_encode([
            'result' => $result,
            'published' => is_file($target) ? str_replace("\r\n", "\n", file_get_contents($target)) : null,
            'leftovers' => array_values(array_diff(scandir($directory), ['.', '..', 'snapshot.sql', basename((string) $binary)])),
        ]);
    }
} finally {
    foreach (array_diff(scandir($directory), ['.', '..']) as $file) {
        unlink($directory . DIRECTORY_SEPARATOR . $file);
    }
    rmdir($directory);
}
