<?php

use Composer\ClassMapGenerator\ClassMapGenerator;
use EvolutionCMS\Console\SiteUpdateCommand;

/*
 * Older updaters overlay vendor before rebuilding the authoritative classmap. Classes that
 * moved out of illuminate/support must be removed by the archive's deletion manifest, which
 * those updaters already consume. A clean vendor cannot reproduce the surviving duplicates.
 */
test('legacy Illuminate cleanup leaves an unambiguous and usable collection classmap', function () {
    $core = dirname(__DIR__, 3);
    $root = str_replace('\\', '/', sys_get_temp_dir()) . '/evo-legacy-illuminate-' . bin2hex(random_bytes(6));
    // Old sites may have relocated core; {core} must not assume the default folder name.
    $targetCore = $root . '/relocated-core/';
    $illuminate = $targetCore . 'vendor/illuminate/';
    $moved = [
        'Arr.php' => ['collections/Arr.php', 'class'],
        'Collection.php' => ['collections/Collection.php', 'class'],
        'Enumerable.php' => ['collections/Enumerable.php', 'interface'],
        'HigherOrderCollectionProxy.php' => ['collections/HigherOrderCollectionProxy.php', 'class'],
        'LazyCollection.php' => ['collections/LazyCollection.php', 'class'],
        'Reflector.php' => ['reflection/Reflector.php', 'class'],
        'Traits/Conditionable.php' => ['conditionable/Traits/Conditionable.php', 'trait'],
        'Traits/EnumeratesValues.php' => ['collections/Traits/EnumeratesValues.php', 'trait'],
        'Traits/Macroable.php' => ['macroable/Traits/Macroable.php', 'trait'],
        'Traits/ReflectsClosures.php' => ['reflection/Traits/ReflectsClosures.php', 'trait'],
    ];

    try {
        foreach ($moved as $old => [$replacement, $kind]) {
            $namespace = 'Illuminate\\Support' . (str_starts_with($old, 'Traits/') ? '\\Traits' : '');
            $name = basename($old, '.php');
            // Preserve the old interface's signature responsible for the reported fatal error.
            $body = $name === 'Enumerable' ? 'public function shuffle($seed = null);' : '';
            foreach (['support/' . $old, $replacement] as $relative) {
                if (!is_dir(dirname($illuminate . $relative))) {
                    mkdir(dirname($illuminate . $relative), 0777, true);
                }
            }
            file_put_contents($illuminate . 'support/' . $old, "<?php\nnamespace $namespace;\n$kind $name { $body }\n");
            copy($core . '/vendor/illuminate/' . $replacement, $illuminate . $replacement);
        }
        file_put_contents($illuminate . 'support/Unrelated.php', '<?php namespace Illuminate\\Support; class Unrelated {}');

        $scan = static function () use ($illuminate): ClassMapGenerator {
            $generator = new ClassMapGenerator();
            // support first models a rebuild that selects surviving legacy definitions.
            foreach (['support', 'collections', 'conditionable', 'macroable', 'reflection'] as $package) {
                $generator->scanPaths($illuminate . $package, null, 'psr-4', 'Illuminate\\Support\\');
            }

            return $generator;
        };
        expect($scan()->getClassMap()->getAmbiguousClasses(false))->toHaveCount(count($moved));

        $probe = $root . '/probe.php';
        file_put_contents($probe, <<<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$loader = new Composer\Autoload\ClassLoader();
$loader->addClassMap(require $argv[2]);
$loader->setClassMapAuthoritative(true);
$loader->register(true);

$items = new Illuminate\Support\Collection([3, 1, 2]);
$items->when(true, static fn ($values) => $values->push(4));
Illuminate\Support\Collection::macro('totalForCleanupTest', fn () => $this->sum());
echo json_encode([
    $items->shuffle()->sort()->values()->all(),
    (new Illuminate\Support\LazyCollection([1, 2]))->map(static fn ($value) => $value * 2)->all(),
    Illuminate\Support\Arr::get(['nested' => ['value' => 7]], 'nested.value'),
    (new Illuminate\Support\Collection([(object) ['value' => 9]]))->map->value->all(),
    $items->totalForCleanupTest(),
]);
PHP);
        $mapPath = $root . '/classmap.php';
        // Reproduce the exact failure after the earlier Collection/Conditionable cleanup:
        // the current Collection still encounters the old Enumerable during autoloading.
        file_put_contents($mapPath, '<?php return ' . var_export([
            'Illuminate\\Support\\Collection' => $illuminate . 'collections/Collection.php',
            'Illuminate\\Support\\Enumerable' => $illuminate . 'support/Enumerable.php',
        ], true) . ';');
        $output = evoRunPhp($probe, [$core, $mapPath], $exitCode);
        expect($exitCode)->not->toBe(0);
        expect($output)->toContain('must be compatible with Illuminate\\Support\\Enumerable::shuffle(');

        $manifest = file(dirname($core) . '/install/stubs/file_for_delete.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        // Use the manifest protocol understood by 3.5.7 and the web installer, twice to cover
        // retries. No new updater method can repair a failure in an already running old updater.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            foreach ($manifest as $entry) {
                if (!str_starts_with(trim($entry), '{core}')) {
                    continue;
                }
                $path = str_replace('{core}', $targetCore, trim($entry));
                if (is_file($path)) {
                    unlink($path);
                } elseif (is_dir($path)) {
                    SiteUpdateCommand::rmdirs($path);
                }
            }
        }

        $classMap = $scan()->getClassMap();
        expect($classMap->getAmbiguousClasses(false))->toBe([]);
        foreach ($moved as $old => [$replacement]) {
            $class = 'Illuminate\\Support\\' . str_replace('/', '\\', substr($old, 0, -4));
            expect(is_file($illuminate . 'support/' . $old))->toBeFalse();
            expect(str_replace('\\', '/', $classMap->getMap()[$class]))->toBe($illuminate . $replacement);
            expect(hash_file('sha256', $illuminate . $replacement))
                ->toBe(hash_file('sha256', $core . '/vendor/illuminate/' . $replacement));
        }
        expect(is_file($illuminate . 'support/Unrelated.php'))->toBeTrue();

        file_put_contents($mapPath, '<?php return ' . var_export($classMap->getMap(), true) . ';');
        $output = evoRunPhp($probe, [$core, $mapPath], $exitCode);
        expect($exitCode)->toBe(0, $output);
        expect(json_decode($output, true, flags: JSON_THROW_ON_ERROR))
            ->toBe([[1, 2, 3, 4], [2, 4], 7, [9], 10]);
    } finally {
        SiteUpdateCommand::rmdirs($root);
    }
});
