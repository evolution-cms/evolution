<?php

declare(strict_types=1);

/** @return list<string> */
function evoExtraNames(string $input): array
{
    $names = array_map('trim', explode(',', $input));
    foreach ($names as $name) {
        if (preg_match('~\A[a-z0-9]+(?:[._-][a-z0-9]+)*/[a-z0-9]+(?:(?:[._]|-{1,2})[a-z0-9]+)*\z~', $name) !== 1) {
            throw new InvalidArgumentException('EVO_EXTRAS must contain comma-separated vendor/package names');
        }
    }

    return array_values(array_unique($names));
}

function evoExtraManifest(array $manifest, array $names): array
{
    $manifest += ['name' => 'evolutioncms/custom', 'require' => []];
    foreach ($names as $name) {
        $manifest['require'][$name] ??= '*';
    }

    return $manifest;
}

if (realpath($argv[0] ?? '') !== __FILE__) {
    return;
}

try {
    $names = evoExtraNames($argv[1] ?? '');
    $path = 'custom/composer.json';
    $manifest = is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
    if ((!is_dir('custom') && !mkdir('custom', 0755, true))
        || file_put_contents($path, json_encode(evoExtraManifest($manifest, $names), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n") === false) {
        throw new RuntimeException('Unable to write the Evo custom Composer manifest');
    }

    $command = [
        'composer', 'update', '--no-dev', '--no-interaction', '--prefer-dist',
        '--with-dependencies', '--minimal-changes', '--optimize-autoloader', '--no-scripts',
        ...$names,
    ];
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start Composer');
    }
    exit(proc_close($process));
} catch (InvalidArgumentException | RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
