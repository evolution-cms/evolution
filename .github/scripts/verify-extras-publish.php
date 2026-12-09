<?php

declare(strict_types=1);

use Composer\InstalledVersions;

require getcwd() . '/vendor/autoload.php';
require __DIR__ . '/prepare-extras-bundle.php';

$providers = [];
foreach (evoExtraNames((string)getenv('EVO_EXTRAS')) as $name) {
    if (!InstalledVersions::isInstalled($name, false)) {
        throw new RuntimeException("Missing package: {$name}");
    }
    echo $name, ' ', InstalledVersions::getPrettyVersion($name), PHP_EOL;

    $directory = InstalledVersions::getInstallPath($name);
    if ($directory === null) {
        continue;
    }
    $manifest = json_decode(file_get_contents($directory . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $providers = array_merge(
        $providers,
        $manifest['extra']['evolution']['providers'] ?? [],
        $manifest['extra']['laravel']['providers'] ?? [],
    );
}

foreach (array_unique($providers) as $provider) {
    $command = [PHP_BINARY, 'artisan', 'vendor:publish', '--provider=' . $provider, '--no-interaction'];
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);
    if (!is_resource($process) || proc_close($process) !== 0) {
        throw new RuntimeException("Publishing failed for {$provider}");
    }
}

if (in_array('EvolutionCMS\\eMCP\\eMCPServiceProvider', $providers, true) && !is_file('custom/config/mcp.php')) {
    throw new RuntimeException('The eMCP provider did not publish its MCP configuration');
}
