<?php

use EvolutionCMS\Console\SiteUpdateCommand;
use EvolutionCMS\Services\MySqlBackupClient;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$pdo = new class ('sqlite::memory:') extends PDO {
    public function getAttribute(int $attribute): mixed
    {
        return $attribute === PDO::ATTR_DRIVER_NAME ? 'mysql' : parent::getAttribute($attribute);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return parent::query(str_starts_with($query, 'SHOW TABLE STATUS') ? "SELECT 'evo_site_content'" : $query);
    }
};

if (function_exists('proc_open') || $pdo->query('SELECT 1')->fetchColumn() !== 1) {
    throw new RuntimeException('The test requires working PDO and disabled process creation.');
}

$directory = tempnam(sys_get_temp_dir(), 'evo-dump-');
unlink($directory);
mkdir($directory);
$binary = $directory . DIRECTORY_SEPARATOR . 'mysqldump';
if (PHP_OS_FAMILY === 'Windows') {
    putenv('PATHEXT=.EXE');
    $binary .= '.EXE';
}
touch($binary);
chmod($binary, 0700);
putenv('PATH=' . $directory);

try {
    if (MySqlBackupClient::find() !== $binary) {
        throw new RuntimeException('The dump client must be discoverable before process creation fails.');
    }

    $config = ['database' => 'cms', 'prefix' => 'evo_'];
    echo MySqlBackupClient::capabilityWarning($pdo, $config), PHP_EOL;

    class_alias(DB::class, 'DB');
    DB::swap(new class ($pdo, $config) {
        public function __construct(private PDO $pdo, private array $config) {}
        public function connection(): self { return $this; }
        public function getDriverName(): string { return 'mysql'; }
        public function getPdo(): PDO { return $this->pdo; }
        public function getConfig(): array { return $this->config; }
    });

    $command = new class extends SiteUpdateCommand {
        public function warn($string, $verbosity = null)
        {
            echo $string, PHP_EOL;
        }

        protected function runCoreMigrations(): void
        {
            throw new UnderflowException('Reached migrations');
        }
    };

    try {
        (new ReflectionMethod($command, 'runFinishSteps'))->invoke($command);
    } catch (UnderflowException $exception) {
        echo $exception->getMessage(), PHP_EOL;
    }
} finally {
    unlink($binary);
    rmdir($directory);
}
