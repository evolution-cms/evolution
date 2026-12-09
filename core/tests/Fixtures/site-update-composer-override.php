<?php

use EvolutionCMS\Console\SiteUpdateCommand;
use EvolutionCMS\Support\UpdateRollback;

$root = sys_get_temp_dir() . '/evo-update-composer-' . bin2hex(random_bytes(6));
define('EVO_BASE_PATH', $root . '/site/');
define('EVO_CORE_PATH', EVO_BASE_PATH . 'core/');
define('IN_MANAGER_MODE', false);
require dirname(__DIR__, 2) . '/vendor/autoload.php';

define('EVO_CLASS', stdClass::class);
$evo = new class {
    public function getVersionData(): array
    {
        return ['version' => '3.5.8'];
    }
};

try {
    mkdir(EVO_CORE_PATH, 0777, true);
    file_put_contents(EVO_CORE_PATH . 'composer.json', '{"name":"fixture/current"}');
    $archive = new ZipArchive();
    $archive->open($root . '/update.zip', ZipArchive::CREATE);
    $archive->addFromString('update/core/composer.json', '{"name":"fixture/updated"}');
    $archive->close();

    putenv('COMPOSER_BINARY');
    putenv('COMPOSER_BIN');
    putenv($argv[1] . '=' . $root . '/missing-composer');

    $command = new class($root . '/update.zip') extends SiteUpdateCommand {
        public array $errors = [];

        public function __construct(private string $archive)
        {
            parent::__construct();
        }

        public function argument($key = null)
        {
            return 'https://github.com/evolution-cms/evolution/tree/3.5.9';
        }

        protected function fetchRepositoryMetadata(string $repository, string $resource): string
        {
            return '[{"name":"3.5.9"}]';
        }

        protected function downloadUpdateArchive(string $url, string $file): bool
        {
            return copy($this->archive, $file);
        }

        protected function createUpdateRollback(): UpdateRollback
        {
            throw new RuntimeException('An update with an unusable Composer reached the overlay.');
        }

        public function line($string, $style = null, $verbosity = null)
        {
        }

        public function error($string, $verbosity = null)
        {
            $this->errors[] = $string;
        }
    };

    $result = $command->startUpdate();
    echo json_encode([
        'result' => $result,
        'errors' => $command->errors,
        'manifest' => file_get_contents(EVO_CORE_PATH . 'composer.json'),
        'siteEntries' => array_values(array_diff(scandir(EVO_BASE_PATH), ['.', '..'])),
    ], JSON_THROW_ON_ERROR);
} finally {
    SiteUpdateCommand::rmdirs($root);
}
