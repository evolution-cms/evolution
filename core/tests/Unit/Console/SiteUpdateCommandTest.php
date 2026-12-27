<?php use EvolutionCMS\Console\SiteUpdateCommand;

beforeEach(function () {
    $this->command = new SiteUpdateCommand();
});

function invokeSiteUpdateMethod(SiteUpdateCommand $command, string $method, array $args = [])
{
    $reflection = new ReflectionClass($command);
    $instanceMethod = $reflection->getMethod($method);

    return $instanceMethod->invokeArgs($command, $args);
}

/**
 * Runs a test without core/vendor/bin on the PATH, as make:site runs.
 *
 * "composer test" puts that directory first on the PATH of its scripts, where a
 * bare "composer" is then the copy of core/vendor.
 */
function withoutBundledComposerOnPath(callable $test): mixed
{
    $path = getenv('PATH');
    $bin = realpath(dirname(__DIR__, 3) . '/vendor/bin');
    $directories = array_filter(
        explode(PATH_SEPARATOR, (string) $path),
        fn (string $directory) => $bin === false || realpath($directory) !== $bin
    );
    putenv('PATH=' . implode(PATH_SEPARATOR, $directories));

    try {
        return $test();
    } finally {
        $path === false ? putenv('PATH') : putenv('PATH=' . $path);
    }
}

test('buildArchiveUrl uses tag archive path for semantic versions', function () {
    $url = invokeSiteUpdateMethod($this->command, 'buildArchiveUrl', ['evolution-cms/evolution', '3.5.5']);

    expect($url)->toBe('https://codeload.github.com/evolution-cms/evolution/zip/refs/tags/3.5.5');
});

test('buildArchiveUrl uses branch archive path for branch refs', function () {
    $url = invokeSiteUpdateMethod($this->command, 'buildArchiveUrl', ['evolution-cms/evolution', '3.5.x']);

    expect($url)->toBe('https://codeload.github.com/evolution-cms/evolution/zip/refs/heads/3.5.x');
});

test('buildArchiveUrl preserves nested branch paths', function () {
    $url = invokeSiteUpdateMethod($this->command, 'buildArchiveUrl', ['vendor/repo', 'feature/test-branch']);

    expect($url)->toBe('https://codeload.github.com/vendor/repo/zip/refs/heads/feature/test-branch');
});

test('buildArchiveUrl uses commit archive path for commit hashes', function () {
    $url = invokeSiteUpdateMethod($this->command, 'buildArchiveUrl', ['evolution-cms/evolution', '922ece66071acecaea9afb8486791738acc6de5e']);

    expect($url)->toBe('https://codeload.github.com/evolution-cms/evolution/zip/922ece66071acecaea9afb8486791738acc6de5e');
});

test('normalizeRequestedVersion keeps explicit refs and normalizes empty input', function () {
    expect(invokeSiteUpdateMethod($this->command, 'normalizeRequestedVersion', ['3.5.x']))->toBe('3.5.x');
    expect(invokeSiteUpdateMethod($this->command, 'normalizeRequestedVersion', ['']))->toBe('null');
    expect(invokeSiteUpdateMethod($this->command, 'normalizeRequestedVersion', [null]))->toBe('null');
});

test('normalizeUpdateRepository trims custom repository slugs', function () {
    expect(invokeSiteUpdateMethod($this->command, 'normalizeUpdateRepository', [' /middleDuckAi/evolution/ ']))
        ->toBe('middleDuckAi/evolution');
});

test('site updater runs core migrations during updates', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');

    expect($source)->toContain('$this->runCoreMigrations();');
    expect($source)->toContain("runCoreShellCommand('php artisan migrate --force')");
    expect($source)->toContain('$this->updateBundledExtrasModule();');
    expect($source)->not->toContain('cli-install.php --typeInstall=2');
    expect(strpos($source, '$this->runCoreMigrations();'))->toBeLessThan(strpos($source, '$this->updateBundledExtrasModule();'));
    expect(strpos($source, '$this->updateBundledExtrasModule();'))->toBeLessThan(strpos($source, "self::rmdirs(EVO_BASE_PATH . 'install')"));
});

test('site updater removes update placeholder files before composer repair', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');
    $pairs = invokeSiteUpdateMethod($this->command, 'updatePlaceholderFilePairs');
    $normalizedPairs = array_map(
        fn (array $pair) => array_map(fn (string $path) => str_replace('\\', '/', $path), $pair),
        $pairs
    );

    $files = substr($source, strpos($source, 'protected function applyNewFiles('));
    $files = substr($files, 0, strpos($files, "\n    }\n"));

    // applyNewFiles() runs right before the Composer repair, inside the rollback.
    expect($source)->toContain("\$this->applyNewFiles(\$targetRef, \$updateRepository, \$rollback);\n                \$this->installComposerDependencies(");
    expect($files)->toContain('$this->cleanupUpdatePlaceholderFiles($rollback);');
    expect($source)->toContain("[EVO_BASE_PATH . 'composer.json', EVO_BASE_PATH . 'config.php.example']");
    expect($files)->toContain('$this->synchronizeComposerVersion();');
    expect(strpos($files, '$this->cleanupUpdatePlaceholderFiles($rollback);'))->toBeLessThan(strpos($files, '$this->synchronizeComposerVersion();'));
    expect($normalizedPairs)->toHaveCount(3);
    expect($normalizedPairs[0][0])->toEndWith('/ht.access');
    expect($normalizedPairs[0][1])->toEndWith('/.htaccess');
    expect($normalizedPairs[1][0])->toEndWith('/sample-robots.txt');
    expect($normalizedPairs[1][1])->toEndWith('/robots.txt');
    expect($normalizedPairs[2][0])->toEndWith('/core/custom/composer.json.example');
    expect($normalizedPairs[2][1])->toEndWith('/core/custom/composer.json');
});

test('update manifest removes the obsolete Collection without removing its replacement', function () {
    $path = dirname(__DIR__, 4) . '/install/stubs/file_for_delete.txt';
    $entries = array_map('trim', file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));

    expect($entries)
        ->toContain('{core}vendor/illuminate/support/Collection.php')
        ->not->toContain('{core}vendor/illuminate/collections/Collection.php');
});

test('site updater repairs composer vendor state before artisan commands', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');
    $composerBinary = getenv('COMPOSER_BINARY');
    $composerBin = getenv('COMPOSER_BIN');

    putenv('COMPOSER_BINARY');
    putenv('COMPOSER_BIN');

    expect($source)
        ->toContain('$this->composerInstallCommand()')
        ->toContain('$this->composerDumpAutoloadCommand()')
        ->toContain("runCoreShellCommand('php artisan package:discover')")
        ->toContain('return self::FAILURE')
        ->toContain('catch (\Throwable $exception)')
        ->not->toContain('new Application()')
        ->not->toContain("runCoreShellCommand('composer update')");

    expect($source)->toContain('$this->installComposerDependencies($resolvedLock, $customPackageNames);');
    expect(strpos($source, '$this->installComposerDependencies($resolvedLock, $customPackageNames);'))->toBeLessThan(strpos($source, '$this->runCoreMigrations();'));
    expect(strpos($source, '$this->composerInstallCommand()'))->toBeLessThan(strpos($source, '$this->composerDumpAutoloadCommand()'));
    expect(strpos($source, '$this->composerDumpAutoloadCommand()'))->toBeLessThan(strpos($source, "runCoreShellCommand('php artisan package:discover')"));
    $withoutVendorCopy = new class extends SiteUpdateCommand {
        protected function bundledComposerScript(): string
        {
            return sys_get_temp_dir() . '/no-such-dir-' . getmypid() . '/composer';
        }
    };
    withoutBundledComposerOnPath(function () use ($withoutVendorCopy) {
        expect(invokeSiteUpdateMethod($withoutVendorCopy, 'composerInstallCommand'))
            ->toBe('composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --classmap-authoritative --no-scripts');
        expect(invokeSiteUpdateMethod($withoutVendorCopy, 'composerDumpAutoloadCommand'))
            ->toBe('composer dump-autoload -o --no-dev --classmap-authoritative --no-scripts');
    });

    $composerBinary === false ? putenv('COMPOSER_BINARY') : putenv('COMPOSER_BINARY=' . $composerBinary);
    $composerBin === false ? putenv('COMPOSER_BIN') : putenv('COMPOSER_BIN=' . $composerBin);
});

test('ordinary composer lifecycle does not synchronize root version metadata', function () {
    $composer = json_decode(
        (string) file_get_contents(dirname(__DIR__, 3) . '/composer.json'),
        true
    );
    $scripts = $composer['scripts'] ?? [];

    expect($scripts)->toHaveKey('sync-replace');
    expect($scripts)->not->toHaveKey('pre-install-cmd');
    expect($scripts)->not->toHaveKey('pre-update-cmd');
});

test('site updater accepts only real composer package names for scoped updates', function () {
    expect(invokeSiteUpdateMethod($this->command, 'isComposerPackageName', ['seiger/scommerce']))->toBeTrue();
    expect(invokeSiteUpdateMethod($this->command, 'isComposerPackageName', ['evolution-cms/eai']))->toBeTrue();
    expect(invokeSiteUpdateMethod($this->command, 'isComposerPackageName', ['php']))->toBeFalse();
    expect(invokeSiteUpdateMethod($this->command, 'isComposerPackageName', ['ext-json']))->toBeFalse();
    expect(invokeSiteUpdateMethod($this->command, 'isComposerPackageName', ['bad package']))->toBeFalse();
});

test('site updater builds scoped composer update for custom packages', function () {
    $arguments = (new EvolutionCMS\Services\CustomComposerPackages(sys_get_temp_dir()))->updateArguments([
        'evolution-cms/eai' => '1.2.3',
        'php' => '',
        'Seiger/sTask' => '1.0.10',
        'bad package' => '',
        'seiger/scommerce' => '',
    ], true);

    // Each package is quoted with escapeshellarg(), whose quoting style is platform specific,
    // so the expectation is quoted the same way.
    $quoted = implode(' ', array_map('escapeshellarg', [
        'evolution-cms/eai:1.2.3',
        'seiger/stask:1.0.10',
        'seiger/scommerce',
    ]));

    // --with-all-dependencies would let Composer move the core's own packages too.
    expect($arguments)
        ->toBe("{$quoted} --with-dependencies --minimal-changes --no-dev --no-interaction --prefer-dist --optimize-autoloader --classmap-authoritative --no-scripts");
});

test('site updater accepts configured composer binary', function () {
    $composerBinary = getenv('COMPOSER_BINARY');

    putenv('COMPOSER_BINARY=/home/evo/.composer/composer');

    $binary = escapeshellarg('/home/evo/.composer/composer');

    expect(invokeSiteUpdateMethod($this->command, 'composerInstallCommand'))
        ->toBe("{$binary} install --no-dev --no-interaction --prefer-dist --optimize-autoloader --classmap-authoritative --no-scripts");
    expect(invokeSiteUpdateMethod($this->command, 'composerDumpAutoloadCommand'))
        ->toBe("{$binary} dump-autoload -o --no-dev --classmap-authoritative --no-scripts");

    $composerBinary === false ? putenv('COMPOSER_BINARY') : putenv('COMPOSER_BINARY=' . $composerBinary);
});

test('site updater runs the Composer of core/vendor through PHP', function () {
    $composerBinary = getenv('COMPOSER_BINARY');
    $bundled = dirname(__DIR__, 3) . '/vendor/bin/composer';

    putenv('COMPOSER_BINARY=' . $bundled);

    try {
        // The overlay drops the executable bit of vendor/bin/composer.
        expect(invokeSiteUpdateMethod($this->command, 'composerInstallCommand'))
            ->toStartWith(invokeSiteUpdateMethod($this->command, 'phpBinaryCommand') . ' ' . escapeshellarg(realpath($bundled)) . ' install');
    } finally {
        $composerBinary === false ? putenv('COMPOSER_BINARY') : putenv('COMPOSER_BINARY=' . $composerBinary);
    }
});

test('site updater checks user local composer path as a fallback', function () {
    $home = getenv('HOME');

    putenv('HOME=/home/evo');

    expect(invokeSiteUpdateMethod($this->command, 'composerBinaryCandidates'))
        ->toContain('/home/evo/.composer/composer');

    $home === false ? putenv('HOME') : putenv('HOME=' . $home);
});

test('site updater can read bundled extras installer metadata', function () {
    $moduleFile = dirname(__DIR__, 4) . '/install/assets/modules/store.tpl';

    $params = invokeSiteUpdateMethod($this->command, 'parseInstallerDocblock', [$moduleFile]);
    $moduleCode = invokeSiteUpdateMethod($this->command, 'readInstallerModuleCode', [$moduleFile]);

    expect($params['name'])->toBe('Extras');
    expect($params['version'])->toBe('0.2.0');
    expect($params['guid'])->toBe('store435243542tf542t5t');
    expect($moduleCode)->toContain("assets/modules/store/core.php");
});

test('composer detection uses a probe the local shell actually understands', function () {
    $source = file_get_contents(dirname(__DIR__, 3) . '/src/Traits/RunsComposerShell.php');

    expect($source)
        ->toContain("'where ' . escapeshellarg(\$command) . ' >NUL 2>NUL'")
        ->toContain("'command -v ' . escapeshellarg(\$command) . ' >/dev/null 2>&1'");
});

test('shellCommandExists finds a command that is really on PATH', function () {
    $present = windows_os() ? 'where' : 'sh';

    expect(invokeSiteUpdateMethod($this->command, 'shellCommandExists', [$present]))->toBeTrue()
        ->and(invokeSiteUpdateMethod($this->command, 'shellCommandExists', ['evo-no-such-command-here']))->toBeFalse();
});

test('composer binary candidates cover windows layouts as well as posix ones', function () {
    $programData = getenv('ProgramData');
    $appData = getenv('APPDATA');

    putenv('ProgramData=C:\ProgramData');
    putenv('APPDATA=C:\Users\evo\AppData\Roaming');

    $candidates = invokeSiteUpdateMethod($this->command, 'composerBinaryCandidates');

    expect($candidates)
        ->toContain('/usr/local/bin/composer')
        ->toContain('C:/ProgramData/ComposerSetup/bin/composer.bat')
        ->toContain('C:/Users/evo/AppData/Roaming/Composer/composer.bat');

    $programData === false ? putenv('ProgramData') : putenv('ProgramData=' . $programData);
    $appData === false ? putenv('APPDATA') : putenv('APPDATA=' . $appData);
});

test('isExecutableFile accepts a windows shim that is_executable rejects', function () {
    $path = sys_get_temp_dir() . '/evo-composer-probe-' . getmypid() . '.bat';
    file_put_contents($path, '@echo off');

    try {
        $expected = windows_os() ? true : is_executable($path);

        expect(invokeSiteUpdateMethod($this->command, 'isExecutableFile', [$path]))->toBe($expected)
            ->and(invokeSiteUpdateMethod($this->command, 'isExecutableFile', [$path . '.missing']))->toBeFalse();
    } finally {
        @unlink($path);
    }
});

/**
 * Update package guards.
 *
 * A failed or truncated download must stop the command before any site file is
 * replaced, and before composer, migrations and seeders run against code that
 * was never updated.
 */

function updateGuardWorkspace(): string
{
    $path = sys_get_temp_dir() . '/evo-update-guard-' . getmypid() . '-' . uniqid();
    mkdir($path, 0777, true);

    return $path;
}

test('downloadUpdateArchive rejects a download that returned nothing', function () {
    $workspace = updateGuardWorkspace();
    $target = $workspace . '/new_version.zip';

    try {
        // A failed transfer warns before returning false; that diagnostic is the
        // expected behaviour here, so it is swallowed rather than reported as noise.
        set_error_handler(static fn () => true);
        try {
            $missing = invokeSiteUpdateMethod($this->command, 'downloadUpdateArchive', [$workspace . '/absent.zip', $target]);
        } finally {
            restore_error_handler();
        }

        // An empty body stands in for a transfer that connected but delivered nothing.
        $empty = invokeSiteUpdateMethod($this->command, 'downloadUpdateArchive', ['data://text/plain,', $target]);

        expect($missing)->toBeFalse()
            ->and($empty)->toBeFalse()
            ->and(file_exists($target))->toBeFalse();
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('downloadUpdateArchive stores a payload it actually received', function () {
    $workspace = updateGuardWorkspace();
    $source = $workspace . '/source.zip';
    $target = $workspace . '/new_version.zip';
    file_put_contents($source, 'payload-bytes');

    try {
        expect(invokeSiteUpdateMethod($this->command, 'downloadUpdateArchive', [$source, $target]))->toBeTrue()
            ->and(file_get_contents($target))->toBe('payload-bytes');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('extractUpdateArchive refuses an empty file that opens as a valid archive', function () {
    $workspace = updateGuardWorkspace();
    $file = $workspace . '/new_version.zip';
    file_put_contents($file, '');
    $tempDir = $workspace . '/_temp';

    try {
        // ZipArchive::open() reports success for a zero byte file, so the entry
        // count is what has to rule it out.
        expect(invokeSiteUpdateMethod($this->command, 'extractUpdateArchive', [$file, $tempDir]))->toBeFalse();
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('extractUpdateArchive refuses a truncated or wrong payload without throwing', function () {
    $workspace = updateGuardWorkspace();
    $tempDir = $workspace . '/_temp';

    try {
        foreach (['<html>404 Not Found</html>', "PK\x03\x04truncated-archive"] as $index => $content) {
            $file = $workspace . '/payload' . $index . '.zip';
            file_put_contents($file, $content);

            expect(invokeSiteUpdateMethod($this->command, 'extractUpdateArchive', [$file, $tempDir]))->toBeFalse();
        }
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('extractUpdateArchive unpacks a real archive', function () {
    $workspace = updateGuardWorkspace();
    $file = $workspace . '/new_version.zip';
    $tempDir = $workspace . '/_temp';

    $zip = new ZipArchive();
    $zip->open($file, ZipArchive::CREATE);
    $zip->addFromString('evolution-3.5.9/index.php', '<?php // new core');
    $zip->close();

    try {
        expect(invokeSiteUpdateMethod($this->command, 'extractUpdateArchive', [$file, $tempDir]))->toBeTrue()
            ->and(file_get_contents($tempDir . '/evolution-3.5.9/index.php'))->toBe('<?php // new core');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('resolveExtractedRoot names the single unpacked directory and rejects anything else', function () {
    $workspace = updateGuardWorkspace();

    try {
        $one = $workspace . '/one';
        mkdir($one . '/evolution-3.5.9', 0777, true);

        $none = $workspace . '/none';
        mkdir($none, 0777, true);

        $many = $workspace . '/many';
        mkdir($many . '/evolution-3.5.9', 0777, true);
        mkdir($many . '/planted', 0777, true);

        expect(invokeSiteUpdateMethod($this->command, 'resolveExtractedRoot', [$one]))->toBe('evolution-3.5.9')
            ->and(invokeSiteUpdateMethod($this->command, 'resolveExtractedRoot', [$none]))->toBe('')
            ->and(invokeSiteUpdateMethod($this->command, 'resolveExtractedRoot', [$many]))->toBe('')
            ->and(invokeSiteUpdateMethod($this->command, 'resolveExtractedRoot', [$workspace . '/absent']))->toBe('');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('startUpdate aborts on a bad package before touching the site', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');
    $start = strpos($source, 'Start download Evolution CMS');
    $move = strpos($source, 'self::moveFiles($temp_dir');
    $prelude = substr($source, $start, $move - $start);

    // Every guard has to sit between the download and the first site write.
    expect($prelude)->toContain('downloadUpdateArchive')
        ->and($prelude)->toContain('extractUpdateArchive')
        ->and($prelude)->toContain('resolveExtractedRoot')
        ->and($prelude)->toContain('preflightComposer')
        ->and(substr_count($prelude, 'return false;'))->toBe(4);
});

test('a failed update exits with a failure code', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');

    // The manager update task reads the exit code: a mistyped fork branch is no success.
    expect(substr_count($source, 'return $this->startUpdate() === false ? self::FAILURE : self::SUCCESS;'))->toBe(2)
        ->and($source)->toContain("Could not read the tags of ' . \$updateRepository . ' from GitHub. Nothing was changed.');\n\n            return false;");
});

$upstreamTags = ['nightly-3.5.x', '3.5.8', '3.5.7', '3.5.10-beta', '2.0.4', '4.0.0'];

test('an explicit ref always wins, in either direction', function () use ($upstreamTags) {
    $nightly = ['version' => '3.5.9', 'ref' => '3.5.x'];
    $release = ['version' => '3.5.8'];

    expect(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['3.5.8', $nightly, $upstreamTags]))->toBe('3.5.8')
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['3.5.x', $release, $upstreamTags]))->toBe('3.5.x')
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['3.5.x', $nightly, $upstreamTags]))->toBe('3.5.x');
});

test('a site updated from a branch or the nightly tag follows it again', function () use ($upstreamTags) {
    expect(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.5.9', 'ref' => '3.5.x'], $upstreamTags]))->toBe('3.5.x')
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.5.9', 'ref' => 'nightly-3.5.x'], $upstreamTags]))->toBe('nightly-3.5.x')
        // Once the branch version matches the release, the note still keeps it on the branch.
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.5.8', 'ref' => '3.5.x'], $upstreamTags]))->toBe('3.5.x');
});

test('an update without a version never moves a development build back to a release', function () use ($upstreamTags) {
    // 3.5.x without a note: installed by Composer, from a git checkout, or by the 3.5.8 updater.
    expect(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.5.9'], $upstreamTags]))->toBe('3.5.x')
        // A pinned commit is no line to follow, but neither is it downgraded.
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.5.9', 'ref' => '922ece660'], $upstreamTags]))->toBe('3.5.x')
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.6.0'], []]))->toBe('3.6.x');
});

test('a release moves only to a newer release of its major version', function () use ($upstreamTags) {
    expect(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.5.7'], $upstreamTags]))->toBe('3.5.8')
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => '3.5.8'], $upstreamTags]))->toBe('')
        ->and(invokeSiteUpdateMethod($this->command, 'resolveTargetRef', ['null', ['version' => 'unknown'], $upstreamTags]))->toBe('');
});

test('latestStableTag compares versions and skips other majors, pre-releases and moving tags', function () {
    $tags = ['nightly-3.5.x', '3.5.9', '3.5.10', '3.5.11-beta', '4.0.0', 'v3.9.9'];

    expect(invokeSiteUpdateMethod($this->command, 'latestStableTag', [$tags, 3]))->toBe('3.5.10')
        ->and(invokeSiteUpdateMethod($this->command, 'latestStableTag', [$tags, 2]))->toBe('');
});

test('extractTagNames reads names from the GitHub tags response', function () {
    $response = [['name' => 'nightly-3.5.x'], ['name' => '3.5.8'], ['commit' => []], 'junk'];

    expect(invokeSiteUpdateMethod($this->command, 'extractTagNames', [$response]))->toBe(['nightly-3.5.x', '3.5.8'])
        ->and(invokeSiteUpdateMethod($this->command, 'extractTagNames', [null]))->toBe([]);
});

test('buildArchiveUrl downloads a known non-release tag from the tag path', function () {
    $url = invokeSiteUpdateMethod($this->command, 'buildArchiveUrl', ['evolution-cms/evolution', 'nightly-3.5.x', ['nightly-3.5.x', '3.5.8']]);

    expect($url)->toBe('https://codeload.github.com/evolution-cms/evolution/zip/refs/tags/nightly-3.5.x')
        ->and(invokeSiteUpdateMethod($this->command, 'buildArchiveUrl', ['evolution-cms/evolution', '3.5.x', ['nightly-3.5.x']]))
        ->toBe('https://codeload.github.com/evolution-cms/evolution/zip/refs/heads/3.5.x');
});

function versionFileCommand(string $file): SiteUpdateCommand
{
    return new class($file) extends SiteUpdateCommand {
        public function __construct(private string $file)
        {
            parent::__construct();
        }

        protected function versionFilePath(): string
        {
            return $this->file;
        }
    };
}

test('recordInstallSource notes the ref in the overlaid version file and keeps its data', function () {
    $workspace = updateGuardWorkspace();
    $file = $workspace . '/version.php';
    // What the 3.5.x archive ships.
    file_put_contents($file, SiteUpdateCommand::buildVersionFile([
        'version' => '3.5.9',
        'release_date' => 'Oct 3, 2026',
        'branch' => 'Evolution CMS',
        'full_appname' => 'Evolution CMS 3.5.9 (Oct 3, 2026)',
    ]));
    $command = versionFileCommand($file);

    try {
        invokeSiteUpdateMethod($command, 'recordInstallSource', ['3.5.x', 'evolution-cms/evolution']);
        // The next nightly update records the ref over the same data again.
        invokeSiteUpdateMethod($command, 'recordInstallSource', ['3.5.x', 'evolution-cms/evolution']);

        expect(include $file)->toBe([
            'version' => '3.5.9',
            'release_date' => 'Oct 3, 2026',
            'branch' => 'Evolution CMS',
            'full_appname' => 'Evolution CMS 3.5.9 (Oct 3, 2026)',
            'ref' => '3.5.x',
        ])
            ->and(invokeSiteUpdateMethod($command, 'describeInstalledVersion'))->toBe('Evolution CMS 3.5.9 (Oct 3, 2026) from 3.5.x');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a crafted ref is written to the version file as data', function () {
    $workspace = updateGuardWorkspace();
    $file = $workspace . '/version.php';
    file_put_contents($file, SiteUpdateCommand::buildVersionFile(['version' => '3.5.9']));
    $command = versionFileCommand($file);
    $ref = "x'];echo 'pwned';//";

    try {
        invokeSiteUpdateMethod($command, 'recordInstallSource', [$ref, "x/y'];echo 'pwned';//"]);

        expect((include $file)['ref'])->toBe($ref)
            ->and((include $file)['repository'])->toBe("x/y'];echo 'pwned';//");
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a fork branch is noted with its repository, a release of the official one drops both', function () {
    $workspace = updateGuardWorkspace();
    $file = $workspace . '/version.php';
    $archive = ['version' => '3.5.9', 'full_appname' => 'Evolution CMS 3.5.9 (Oct 3, 2026)'];
    file_put_contents($file, SiteUpdateCommand::buildVersionFile($archive));
    $command = versionFileCommand($file);

    try {
        invokeSiteUpdateMethod($command, 'recordInstallSource', ['fix-table-prefix', 'middleDuckAi/evolution']);

        expect(include $file)->toBe($archive + ['ref' => 'fix-table-prefix', 'repository' => 'middleDuckAi/evolution'])
            ->and(invokeSiteUpdateMethod($command, 'describeInstalledVersion'))
            ->toBe('Evolution CMS 3.5.9 (Oct 3, 2026) from middleDuckAi/evolution fix-table-prefix');

        // Back to 3.5.8: the version file of an archive never carries the note, and
        // even one that did is cleared for a release of the official repository.
        invokeSiteUpdateMethod($command, 'recordInstallSource', ['3.5.8', 'evolution-cms/evolution']);

        expect(include $file)->toBe($archive)
            ->and(invokeSiteUpdateMethod($command, 'describeInstalledVersion'))->toBe('Evolution CMS 3.5.9 (Oct 3, 2026)');

        // A release tag of a fork keeps the fork, so an update without a version stays there.
        invokeSiteUpdateMethod($command, 'recordInstallSource', ['3.5.9', 'middleDuckAi/evolution']);

        expect(include $file)->toBe($archive + ['repository' => 'middleDuckAi/evolution']);
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('parseGitHubSource reads the URLs a browser shows for a branch, tag or commit', function () {
    $parse = fn (string $value) => invokeSiteUpdateMethod($this->command, 'parseGitHubSource', [$value]);

    expect($parse('https://github.com/middleDuckAi/evolution/tree/fix-table-prefix'))
        ->toBe(['repository' => 'middleDuckAi/evolution', 'ref' => 'fix-table-prefix'])
        ->and($parse('https://github.com/middleDuckAi/evolution/tree/feature/nested-branch/'))
        ->toBe(['repository' => 'middleDuckAi/evolution', 'ref' => 'feature/nested-branch'])
        ->and($parse('github.com/middleDuckAi/evolution/releases/tag/3.5.9-fork'))
        ->toBe(['repository' => 'middleDuckAi/evolution', 'ref' => '3.5.9-fork'])
        ->and($parse('https://www.github.com/middleDuckAi/evolution.git/commit/922ece66071acecaea9afb8486791738acc6de5e?diff=split'))
        ->toBe(['repository' => 'middleDuckAi/evolution', 'ref' => '922ece66071acecaea9afb8486791738acc6de5e'])
        ->and($parse('https://github.com/evolution-cms/evolution/tree/3.5.x'))
        ->toBe(['repository' => 'evolution-cms/evolution', 'ref' => '3.5.x'])
        // Plain refs keep their meaning.
        ->and($parse('3.5.x'))->toBeNull()
        ->and($parse('3.5.8'))->toBeNull()
        ->and($parse('null'))->toBeNull()
        ->and($parse('https://gitlab.com/middleDuckAi/evolution/tree/x'))->toBeNull();
});

test('parseGitHubSource refuses a URL without a ref or with a ref git would refuse', function (string $url) {
    invokeSiteUpdateMethod($this->command, 'parseGitHubSource', [$url]);
})->with([
    'https://github.com/middleDuckAi/evolution',
    'https://github.com/middleDuckAi/evolution/tree/a..b',
    'https://github.com/middleDuckAi/evolution/tree/a%20b',
    'https://github.com/middleDuckAi/evolution/tree/a%0Ab',
    'https://github.com/middleDuckAi/evolution/tree/a~1',
])->throws(InvalidArgumentException::class);

test('the command help lists every version format with an example', function () {
    $help = $this->command->getHelp();
    $argument = $this->command->getDefinition()->getArgument('version')->getDescription();

    expect($help)->toContain('Version formats:')
        ->and($help)->toContain('(none)')
        ->and($help)->toContain('php artisan make:site update 3.6.0')
        ->and($help)->toContain('php artisan make:site update 3.6.x')
        ->and($help)->toContain('php artisan make:site update nightly-3.6.x')
        ->and($help)->toContain('922ece660')
        ->and($help)->toContain('https://github.com/<owner>/<repo>/tree/<branch or tag>')
        ->and($help)->toContain('https://github.com/<owner>/<repo>/releases/tag/<tag>')
        ->and($help)->toContain('https://github.com/<owner>/<repo>/commit/<hash>')
        ->and($help)->toContain('--repository=<owner>/<repo>')
        ->and($help)->toContain('php artisan make:site update https://github.com/middleDuckAi/evolution/tree/add-folder-copying')
        ->and($argument)->toContain('(3.6.0)')
        ->and($argument)->toContain('(3.6.x)')
        ->and($argument)->toContain('(nightly-3.6.x)')
        ->and($argument)->toContain('https://github.com/owner/evolution/tree/branch');
});

test('a version that cannot be used is answered with the formats', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');
    $download = substr($source, strpos($source, "Could not download the update package. Nothing was changed.'"), 300);

    expect($source)->toContain("catch (\\InvalidArgumentException \$exception) {\n            \$this->error(\$exception->getMessage());\n            \$this->line(self::VERSION_FORMATS);")
        ->and($download)->toContain('$this->line(self::VERSION_FORMATS);');
});

test('an update without a version stays in the repository the site came from', function () {
    expect(invokeSiteUpdateMethod($this->command, 'resolveUpdateRepository', ['middleDuckAi/evolution']))->toBe('middleDuckAi/evolution')
        ->and(invokeSiteUpdateMethod($this->command, 'resolveUpdateRepository', [' middleDuckAi/evolution/ ']))->toBe('middleDuckAi/evolution');

    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');

    // An explicit plain version is how a site switches back from a fork.
    expect($source)->toContain("\$requestedVersion === 'null' ? (string) (\$currentVersion['repository'] ?? '') : ''");
});

test('the commit of a branch archive is noted, so the manager can tell when the branch moved', function () {
    $workspace = updateGuardWorkspace();
    $archive = $workspace . '/new_version.zip';
    $file = $workspace . '/version.php';
    $zip = new ZipArchive();
    $zip->open($archive, ZipArchive::CREATE);
    $zip->addFromString('evolution-3.5.x/index.php', '<?php');
    // What codeload.github.com writes into every archive.
    $zip->setArchiveComment('5fa4986a322edf06392a415a06d6e98126355ba9');
    $zip->close();
    file_put_contents($file, SiteUpdateCommand::buildVersionFile(['version' => '3.5.9']));
    $command = versionFileCommand($file);

    try {
        expect(invokeSiteUpdateMethod($command, 'extractUpdateArchive', [$archive, $workspace . '/_temp']))->toBeTrue();

        invokeSiteUpdateMethod($command, 'recordInstallSource', ['3.5.x', 'evolution-cms/evolution']);
        expect(include $file)->toBe(['version' => '3.5.9', 'ref' => '3.5.x', 'commit' => '5fa4986a322edf06392a415a06d6e98126355ba9']);

        // A release carries its own version; the commit goes with the ref.
        invokeSiteUpdateMethod($command, 'recordInstallSource', ['3.5.8', 'evolution-cms/evolution']);
        expect(include $file)->toBe(['version' => '3.5.9']);
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('an archive comment that is no commit hash is not noted', function () {
    $workspace = updateGuardWorkspace();
    $archive = $workspace . '/new_version.zip';
    $zip = new ZipArchive();
    $zip->open($archive, ZipArchive::CREATE);
    $zip->addFromString('evolution-3.5.x/index.php', '<?php');
    $zip->setArchiveComment("x'];echo 1;//");
    $zip->close();
    $command = versionFileCommand($workspace . '/version.php');

    try {
        invokeSiteUpdateMethod($command, 'extractUpdateArchive', [$archive, $workspace . '/_temp']);

        $property = new ReflectionProperty(SiteUpdateCommand::class, 'archiveCommit');
        expect($property->getValue($command))->toBe('');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('recordInstallSource leaves a missing version file alone', function () {
    $workspace = updateGuardWorkspace();
    $file = $workspace . '/version.php';

    try {
        invokeSiteUpdateMethod(versionFileCommand($file), 'recordInstallSource', ['3.5.x', 'middleDuckAi/evolution']);

        expect(file_exists($file))->toBeFalse();
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('an update dates the installation anew, and does not mark a site as installed', function () {
    $workspace = updateGuardWorkspace();
    $file = $workspace . '/.install';
    $command = new class($file) extends SiteUpdateCommand {
        public function __construct(private string $file)
        {
            parent::__construct();
        }

        protected function installMarkerFile(): string
        {
            return $this->file;
        }
    };

    try {
        invokeSiteUpdateMethod($command, 'updateInstallTime');
        expect(file_exists($file))->toBeFalse();

        file_put_contents($file, '1000');
        $before = time();
        invokeSiteUpdateMethod($command, 'updateInstallTime');
        expect((int) file_get_contents($file))->toBeGreaterThanOrEqual($before);
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('clearCompiledViews drops the views of the replaced version, also on a switch back', function () {
    $workspace = updateGuardWorkspace();
    file_put_contents($workspace . '/b24302c270cd0a5c777ca9ba56636912.php', '<?php new SimplePie\SimplePie();');
    file_put_contents($workspace . '/.gitignore', "*\n");
    $command = new class($workspace) extends SiteUpdateCommand {
        public function __construct(private string $path)
        {
            parent::__construct();
        }

        protected function compiledViewsPath(): string
        {
            return $this->path;
        }

        public function line($string, $style = null, $verbosity = null)
        {
        }
    };

    try {
        invokeSiteUpdateMethod($command, 'clearCompiledViews');

        expect(glob($workspace . '/*.php'))->toBe([])
            ->and(is_file($workspace . '/.gitignore'))->toBeTrue();
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('make:site clears compiled views after the update seeders', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');

    expect(strpos($source, '$this->clearCompiledViews();'))->toBeGreaterThan(strpos($source, '$this->runUpdateSeeders();'));
});

test('only a release rewrites the version file from release metadata', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');
    $start = strpos($source, 'self::moveFiles($temp_dir');
    $end = strpos($source, '$delete_file = EVO_BASE_PATH');
    $block = substr($source, $start, $end - $start);

    // The nightly release is tagged nightly-3.5.x, which composer.json cannot carry
    // as a version: written to the version file it broke the update halfway.
    expect($block)->toContain("if (\$this->isSemanticVersionTag(\$targetRef)) {\n            \$releases = \$this->fetchRepositoryMetadata(\$updateRepository, 'releases');")
        ->and($block)->toContain('$this->recordInstallSource($targetRef, $updateRepository);');
});

/**
 * Custom Composer packages are checked against the unpacked version before any site
 * file is replaced: at the versions the site runs, moving no package of the core,
 * and never replacing what the Composer of core/vendor runs on.
 */

function preflightWorkspace(): array
{
    $workspace = updateGuardWorkspace();
    $target = $workspace . '/unpacked/core';
    mkdir($target . '/vendor/composer', 0777, true);
    file_put_contents($target . '/composer.json', json_encode(['require' => ['illuminate/contracts' => '^12.0']]));
    file_put_contents($target . '/composer.lock', json_encode(['packages' => [
        ['name' => 'illuminate/contracts', 'version' => 'v12.70.0', 'require' => []],
        ['name' => 'composer/composer', 'version' => '2.9.0', 'require' => ['symfony/finder' => '^7']],
        ['name' => 'symfony/finder', 'version' => 'v7.4.20', 'require' => []],
    ], 'packages-dev' => []]));
    file_put_contents($target . '/vendor/composer/installed.json', json_encode(['packages' => [
        ['name' => 'composer/composer', 'require' => ['symfony/finder' => '^7']],
        ['name' => 'symfony/finder', 'require' => []],
    ]]));
    file_put_contents($workspace . '/custom-composer.json', json_encode(['require' => ['league/csv' => '^9.0']]));

    return [$workspace, $target];
}

/**
 * make:site on a server without a standalone Composer: nothing configured or on the PATH,
 * the copy of core/vendor at $script (null: none either), started by $php.
 *
 * @param array<string, array{0: int, 1: string}> $answers Command fragment => exit code and output, first match wins.
 */
function siteUpdateWithoutComposer(?string $script, string $php = "'php'", string $customComposer = '', array $answers = []): SiteUpdateCommand
{
    return new class($script, $php, $customComposer, $answers) extends SiteUpdateCommand {
        public array $commands = [];
        public array $lines = [];

        public function __construct(private ?string $script, private string $php, private string $customComposer, private array $answers)
        {
            parent::__construct();
        }

        protected function resolveComposerBinaryCommand(): ?string
        {
            return null;
        }

        protected function bundledComposerScript(): string
        {
            return $this->script ?? sys_get_temp_dir() . '/no-such-dir-' . getmypid() . '/composer';
        }

        protected function phpBinaryCommand(): string
        {
            return $this->php;
        }

        protected function customComposerJsonPath(): string
        {
            return $this->customComposer;
        }

        protected function execCoreShellCommand(string $command, ?array &$output = null): int
        {
            $this->commands[] = $command;
            foreach ($this->answers as $fragment => [$exitCode, $text]) {
                if (str_contains($command, $fragment)) {
                    $output = explode("\n", $text);

                    return $exitCode;
                }
            }
            $output = [];

            return 0;
        }

        public function line($string, $style = null, $verbosity = null)
        {
            $this->lines[] = (string) $string;
        }

        public function error($string, $verbosity = null)
        {
            $this->lines[] = 'ERROR ' . $string;
        }
    };
}

/**
 * @param array<string, array{0: int, 1: string}> $answers Command fragment => exit code and output, first match wins.
 *        The update that writes the lock (--no-install) answers as its dry run did, unless named itself.
 */
function preflightCommand(string $customComposer, array $answers, bool|string $allow = false, string $composer = 'composer', bool $report = false): SiteUpdateCommand
{
    return new class($customComposer, $answers, $allow, $composer, $report) extends SiteUpdateCommand {
        public array $commands = [];
        public array $lines = [];
        /** Whether the staged custom composer.json was there when each command ran. */
        public array $staged = [];

        public function __construct(private string $customComposer, private array $answers, private bool|string $allow, private string $composer, private bool $report)
        {
            parent::__construct();
        }

        protected function customComposerJsonPath(): string
        {
            return $this->customComposer;
        }

        protected function allowCustomPackageChanges(): bool|string
        {
            return $this->allow;
        }

        protected function reportsRemedy(): bool
        {
            return $this->report;
        }

        protected function composerBinaryCommand(): string
        {
            return $this->composer;
        }

        protected function execCoreShellCommand(string $command, ?array &$output = null): int
        {
            $this->commands[] = $command;
            if (preg_match('~--working-dir=(["\'])(.+?)\1~', $command, $match) === 1) {
                $this->staged[] = is_file($match[2] . '/custom/composer.json');
            }
            if (str_contains($command, ' --version')) {
                $output = ['Composer version 2.10.3 2026-08-27 13:34:23'];

                return 0;
            }
            foreach ($this->answers as $fragment => [$exitCode, $text]) {
                if (str_contains($command, $fragment) || str_contains(str_replace(' --no-install', ' --dry-run', $command), $fragment)) {
                    $output = explode("\n", $text);
                    if ($exitCode === 0 && str_contains($command, ' --no-install')) {
                        file_put_contents($match[2] . '/composer.lock', json_encode(['packages' => [], 'packages-dev' => [], 'resolved' => $text]));
                    }

                    return $exitCode;
                }
            }
            $output = [];

            return 0;
        }

        public function line($string, $style = null, $verbosity = null)
        {
            $this->lines[] = (string) $string;
        }

        public function error($string, $verbosity = null)
        {
            $this->lines[] = 'ERROR ' . $string;
        }
    };
}

test('custom packages that fit the new version are restored at the versions the site runs', function () {
    [$workspace, $target] = preflightWorkspace();
    $command = preflightCommand($workspace . '/custom-composer.json', [
        '--dry-run' => [0, "Package operations: 1 install, 0 updates, 0 removals\n  - Installing league/csv (9.18.0)"],
    ]);

    try {
        $lock = invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]);
        $arguments = ' update ' . escapeshellarg('league/csv:9.18.0') . ' --with-dependencies --minimal-changes';

        // The answer stands for the lock Composer wrote in the unpacked core.
        expect($lock)->toBe(hash_file('sha256', $target . '/composer.lock'))
            ->and($command->commands)->toHaveCount(3)
            ->and($command->commands[1])->toContain($arguments)
            ->and($command->commands[2])->toContain($arguments)
            ->and($command->commands[2])->toContain('--no-install')
            ->and($command->commands[2])->not->toContain('--dry-run')
            ->and($command->commands[2])->not->toContain('--with-all-dependencies')
            ->and($command->commands[1])->toContain('--working-dir=' . escapeshellarg($target))
            ->and($command->commands[1])->toContain('--dry-run')
            // The check ran against a copy of the site's custom composer.json in the unpacked core...
            ->and($command->staged)->toBe([true, true])
            // ...which is gone again, or moveFiles() would lay it over the site's own.
            ->and(is_file($target . '/custom/composer.json'))->toBeFalse();
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a custom composer.json the unpacked version ships itself is put back after the check', function () {
    [$workspace, $target] = preflightWorkspace();
    mkdir($target . '/custom');
    file_put_contents($target . '/custom/composer.json', '{"shipped": true}');
    $command = preflightCommand($workspace . '/custom-composer.json', ['--dry-run' => [0, '  - Locking league/csv (9.18.0)']]);

    try {
        invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]);

        expect(file_get_contents($target . '/custom/composer.json'))->toBe('{"shipped": true}');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a dry run that moves a package of the core stops the update unless it is accepted', function () {
    [$workspace, $target] = preflightWorkspace();
    $answers = ['--dry-run' => [0, "  - Installing league/csv (9.18.0)\n  - Upgrading illuminate/contracts (v12.70.0 => v12.70.1)"]];

    try {
        $refused = preflightCommand($workspace . '/custom-composer.json', $answers);
        expect(invokeSiteUpdateMethod($refused, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))->toBeNull()
            ->and(implode("\n", $refused->lines))->toContain('illuminate/contracts v12.70.0 => v12.70.1')
            ->and(implode("\n", $refused->lines))->toContain('Nothing was changed')
            ->and(implode("\n", $refused->lines))->toContain('--update-custom-packages');

        $accepted = preflightCommand($workspace . '/custom-composer.json', $answers, true);
        expect(invokeSiteUpdateMethod($accepted, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))
            ->toBe(hash_file('sha256', $target . '/composer.lock'))
            ->and(implode("\n", $accepted->lines))->toContain('accepted: illuminate/contracts v12.70.0 => v12.70.1');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a system task gets the changes to allow, and consent covers exactly those', function () {
    [$workspace, $target] = preflightWorkspace();
    $answer = fn (string $to) => ['--dry-run' => [0, "  - Installing league/csv (9.18.0)\n  - Downgrading brick/math (1.0.0 => $to)"]];
    $arguments = [$target, ['league/csv'], ['league/csv' => '9.18.0']];

    try {
        $refused = preflightCommand($workspace . '/custom-composer.json', $answer('0.20.0'), false, 'composer', true);
        expect(invokeSiteUpdateMethod($refused, 'preflightComposer', $arguments))->toBeNull();
        [$output, $remedy] = \EvolutionCMS\Support\ComposerRemedy::extract(implode("\n", $refused->lines));
        expect($remedy['changes'])->toBe(['brick/math 1.0.0 => 0.20.0'])
            ->and($output)->not->toContain('composer-remedy');

        $accepted = preflightCommand($workspace . '/custom-composer.json', $answer('0.20.0'), $remedy['changes_key']);
        expect(invokeSiteUpdateMethod($accepted, 'preflightComposer', $arguments))->toBe(hash_file('sha256', $target . '/composer.lock'));

        // The branch moved on in between: what nobody was shown is not allowed.
        $other = preflightCommand($workspace . '/custom-composer.json', $answer('0.19.0'), $remedy['changes_key'], 'composer', true);
        expect(invokeSiteUpdateMethod($other, 'preflightComposer', $arguments))->toBeNull()
            ->and(implode("\n", $other->lines))->toContain('brick/math 1.0.0 => 0.19.0');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a resolution that differs from the one the check saw is not applied', function () {
    [$workspace, $target] = preflightWorkspace();
    $shown = ['brick/math 1.0.0 => 0.20.0'];
    $output = fn (string $extra) => [0, "  - Locking league/csv (9.18.0)\n  - Downgrading brick/math (1.0.0 => 0.20.0)" . $extra];
    $arguments = [$target, ['league/csv'], ['league/csv' => '9.18.0']];
    // The dry run comes to the allowed list; the update that writes the lock moves one more package.
    $answers = [
        '--no-install' => $output("\n  - Upgrading illuminate/contracts (v12.70.0 => v12.71.0)"),
        '--dry-run' => $output(''),
    ];

    try {
        $moved = preflightCommand($workspace . '/custom-composer.json', $answers, \EvolutionCMS\Services\CustomComposerPackages::changesKey($shown), 'composer', true);
        expect(invokeSiteUpdateMethod($moved, 'preflightComposer', $arguments))->toBeNull()
            ->and(implode("\n", $moved->lines))->toContain('Nothing was changed');
        // The new list is what the manager asks about next.
        [, $remedy] = \EvolutionCMS\Support\ComposerRemedy::extract(implode("\n", $moved->lines));
        expect($remedy['changes'])->toBe(['brick/math 1.0.0 => 0.20.0', 'illuminate/contracts v12.70.0 => v12.71.0']);

        // The same where no change needed consent at first.
        $unasked = preflightCommand($workspace . '/custom-composer.json', ['--no-install' => $answers['--no-install'], '--dry-run' => [0, '  - Locking league/csv (9.18.0)']]);
        expect(invokeSiteUpdateMethod($unasked, 'preflightComposer', $arguments))->toBeNull();

        // Any change allowed: the log names the ones really made.
        $any = preflightCommand($workspace . '/custom-composer.json', $answers, true);
        expect(invokeSiteUpdateMethod($any, 'preflightComposer', $arguments))->toBe(hash_file('sha256', $target . '/composer.lock'))
            ->and(implode("\n", $any->lines))->toContain('accepted: illuminate/contracts v12.70.0 => v12.71.0');

        $failed = preflightCommand($workspace . '/custom-composer.json', ['--no-install' => [2, 'The "https://repo.packagist.org/packages.json" file could not be downloaded'], '--dry-run' => $output('')], true);
        expect(invokeSiteUpdateMethod($failed, 'preflightComposer', $arguments))->toBeNull()
            ->and(implode("\n", $failed->lines))->toContain('could not be downloaded');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('the lock resolved in the unpacked core leads to local packages from the core of the site', function () {
    $workspace = updateGuardWorkspace();
    $site = $workspace . '/site/core';
    $target = $workspace . '/site/_temp1/evolution/core';
    mkdir($site . '/custom/packages/widget', 0777, true);
    mkdir($target . '/custom', 0777, true);
    $live = str_replace('\\', '/', realpath($site));
    $packages = new \EvolutionCMS\Services\CustomComposerPackages($site);
    $rebased = $packages->rebasedCustomComposerJson(['repositories' => [['type' => 'path', 'url' => 'packages/widget']]], $target);
    $lock = json_encode(['packages' => [
        // The merge plugin puts "custom/" in front.
        ['name' => 'acme/widget', 'version' => 'dev-main', 'dist' => ['type' => 'path', 'url' => 'custom/' . $rebased['repositories'][0]['url']], 'autoload' => new stdClass()],
        ['name' => 'acme/elsewhere', 'version' => '1.0.0', 'dist' => ['type' => 'path', 'url' => '/srv/packages/elsewhere']],
        ['name' => 'acme/zipped', 'version' => '1.0.0', 'dist' => ['type' => 'zip', 'url' => $live . '/custom/artifacts/zipped.zip']],
        ['name' => 'league/csv', 'version' => '9.18.0', 'dist' => ['type' => 'zip', 'url' => 'https://api.github.com/repos/thephpleague/csv/zipball/1']],
    ], 'packages-dev' => []], JSON_UNESCAPED_SLASHES);
    $run = function () use ($target, $lock): array {
        file_put_contents($target . '/composer.lock', $lock);

        return [0, '  - Locking acme/widget (dev-main)'];
    };

    try {
        $staged = new \EvolutionCMS\Services\CustomComposerPackages($target);
        $plan = $staged->resolve($run, 'composer', ['arguments' => 'acme/widget', 'pinsFit' => true], ['acme/widget' => 'dev-main'], ['acme/widget'], false, false, $site);
        $written = json_decode(file_get_contents($target . '/composer.lock'));

        expect($plan['ok'])->toBeTrue()
            ->and($plan['lock'])->toBe($staged->lockHash())
            ->and(array_map(fn ($package) => $package->dist->url, $written->packages))->toBe([
                'custom/packages/widget',
                '/srv/packages/elsewhere',
                'custom/artifacts/zipped.zip',
                'https://api.github.com/repos/thephpleague/csv/zipball/1',
            ])
            ->and($written->packages[0]->autoload)->toBeInstanceOf(stdClass::class);
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('changes that would stop the Composer of core/vendor are not offered for consent', function () {
    [$workspace, $target] = preflightWorkspace();
    $bundled = escapeshellarg(dirname(__DIR__, 3) . '/vendor/bin/composer');
    $command = preflightCommand($workspace . '/custom-composer.json', [
        '--dry-run' => [0, "  - Installing league/csv (9.18.0)\n  - Upgrading symfony/finder (v7.4.20 => v7.4.21)"],
    ], false, $bundled, true);

    try {
        expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))->toBeNull()
            ->and(implode("\n", $command->lines))->toContain('Composer of core/vendor runs on (symfony/finder)')
            ->and(\EvolutionCMS\Support\ComposerRemedy::extract(implode("\n", $command->lines))[1])->toBeNull();
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a refusal names the package whose version is not available', function () {
    [$workspace, $target] = preflightWorkspace();
    $command = preflightCommand($workspace . '/custom-composer.json', [
        'league/csv:9.18.0' => [2, "Loading composer repositories with package information\nYour requirements could not be resolved to an installable set of packages.\n\n  Problem 1\n    - Root composer.json requires league/csv *, found league/csv[0.1.0] but it conflicts with your temporary update constraint (league/csv:9.18.0).\n\nRunning update with --no-dev does not mean require-dev is ignored."],
        '--dry-run' => [0, '  - Installing league/csv (0.1.0)'],
    ]);

    try {
        invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]);

        expect(implode("\n", $command->lines))->toContain('league/csv 9.18.0 => 0.1.0')
            ->toContain('found league/csv[0.1.0] but it conflicts')
            ->not->toContain('Running update with --no-dev');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('versions that no longer fit stop the update, and an accepted change lets Composer choose', function () {
    [$workspace, $target] = preflightWorkspace();
    $answers = [
        'league/csv:9.18.0' => [2, 'Your requirements could not be resolved to an installable set of packages.'],
        '--dry-run' => [0, '  - Installing league/csv (9.30.0)'],
    ];

    try {
        $refused = preflightCommand($workspace . '/custom-composer.json', $answers);
        expect(invokeSiteUpdateMethod($refused, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))->toBeNull()
            ->and(implode("\n", $refused->lines))->toContain('do not fit this version')
            ->and(implode("\n", $refused->lines))->toContain('league/csv 9.18.0 => 9.30.0');

        $shown = preflightCommand($workspace . '/custom-composer.json', $answers, \EvolutionCMS\Services\CustomComposerPackages::changesKey(['league/csv 9.18.0 => 9.30.0']));
        expect(invokeSiteUpdateMethod($shown, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))
            ->toBe(hash_file('sha256', $target . '/composer.lock'))
            ->and($shown->commands[array_key_last($shown->commands)])->toContain(' update ' . escapeshellarg('league/csv') . ' --with-dependencies');

        $accepted = preflightCommand($workspace . '/custom-composer.json', $answers, true);
        expect(invokeSiteUpdateMethod($accepted, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))
            ->toBe(hash_file('sha256', $target . '/composer.lock'))
            ->and($accepted->commands[array_key_last($accepted->commands)])->toContain(' update ' . escapeshellarg('league/csv') . ' --with-dependencies');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('the Composer of core/vendor is never let replace the packages it runs on', function () {
    [$workspace, $target] = preflightWorkspace();
    $bundled = escapeshellarg(dirname(__DIR__, 3) . '/vendor/bin/composer');
    $answers = ['--dry-run' => [0, "  - Installing league/csv (9.18.0)\n  - Upgrading symfony/finder (v7.4.20 => v7.4.21)"]];

    try {
        // Not even when the changes are accepted.
        $command = preflightCommand($workspace . '/custom-composer.json', $answers, true, $bundled);
        expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))->toBeNull()
            ->and(implode("\n", $command->lines))->toContain('Composer of core/vendor runs on (symfony/finder)');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('custom packages the new version ships itself are not restored, but the install is still checked', function () {
    [$workspace, $target] = preflightWorkspace();
    file_put_contents($workspace . '/custom-composer.json', json_encode(['require' => ['illuminate/contracts' => '^12.0']]));
    $command = preflightCommand($workspace . '/custom-composer.json', []);

    try {
        expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['illuminate/contracts'], []]))->toBe('')
            ->and($command->commands)->toHaveCount(1)
            ->and($command->commands[0])->toContain(' install --no-dev')
            ->and($command->commands[0])->toContain('--dry-run');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a custom constraint the release cannot install stops the update before any file changes', function () {
    [$workspace, $target] = preflightWorkspace();
    // The merge plugin runs with "replace": this constraint replaces the core's own.
    file_put_contents($target . '/composer.json', json_encode(['require' => ['symfony/process' => '7.*']]));
    file_put_contents($target . '/composer.lock', json_encode(['packages' => [['name' => 'symfony/process', 'version' => 'v7.4.21']], 'packages-dev' => []]));
    file_put_contents($workspace . '/custom-composer.json', json_encode(['require' => ['symfony/process' => '^6.0']]));
    $command = preflightCommand($workspace . '/custom-composer.json', [
        '--dry-run' => [2, "Your requirements could not be resolved to an installable set of packages.\n  - Root composer.json requires symfony/process ^6.0, found symfony/process[v6.4.0] but these were not loaded."],
    ], true);

    try {
        expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['symfony/process'], []]))->toBeNull()
            // Handed to Composer, not skipped as a package the core requires.
            ->and($command->commands[1])->toContain(escapeshellarg('symfony/process') . ' --with-dependencies')
            ->and(implode("\n", $command->lines))->toContain('Root composer.json requires symfony/process ^6.0')
            ->and(implode("\n", $command->lines))->toContain('Nothing was changed');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('a custom constraint that fails the install alone stops the update too', function () {
    [$workspace, $target] = preflightWorkspace();
    $command = preflightCommand($workspace . '/custom-composer.json', [
        ' install ' => [4, 'Your lock file does not contain a compatible set of packages. Please run composer update.'],
    ]);

    try {
        // league/csv is in the release's lock here, so nothing is restored; the install check still runs.
        file_put_contents($target . '/composer.lock', json_encode(['packages' => [['name' => 'league/csv', 'version' => '9.18.0']], 'packages-dev' => []]));
        expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], []]))->toBeNull()
            ->and(implode("\n", $command->lines))->toContain('does not contain a compatible set of packages');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('without custom packages standalone Composer is probed and bundled Composer gets a dry run', function () {
    [$workspace, $target] = preflightWorkspace();
    $bundled = escapeshellarg(dirname(__DIR__, 3) . '/vendor/bin/composer');
    // The 3.5.8 archive: a vendor directory newer than its own lock.
    $drift = [' install ' => [0, "Installing dependencies from lock file\nPackage operations: 0 installs, 2 updates, 0 removals\n  - Downgrading composer/composer (2.10.3 => 2.10.2)\n  - Downgrading symfony/finder (v7.4.20 => v7.4.14)"]];

    try {
        $standalone = preflightCommand($workspace . '/custom-composer.json', $drift);
        expect(withoutBundledComposerOnPath(fn () => invokeSiteUpdateMethod($standalone, 'preflightComposer', [$target, [], []])))->toBe('')
            ->and($standalone->commands)->toBe(['composer --version --no-ansi']);

        $vendorCopy = preflightCommand($workspace . '/custom-composer.json', $drift, false, $bundled);
        expect(invokeSiteUpdateMethod($vendorCopy, 'preflightComposer', [$target, [], []]))->toBeNull()
            ->and(implode("\n", $vendorCopy->lines))->toContain('Composer of core/vendor runs on (composer/composer, symfony/finder)');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('an archive without vendor is checked with the vendor of the site', function () {
    [$workspace, $target] = preflightWorkspace();
    $siteVendor = $workspace . '/site/vendor';
    mkdir($siteVendor . '/composer', 0777, true);
    rename($target . '/vendor/composer/installed.json', $siteVendor . '/composer/installed.json');
    $manifest = (string) file_get_contents($target . '/composer.json');

    $run = function (string $composer, ?string $presetEnv = null) use ($workspace, $target, $siteVendor): array {
        $command = new class($workspace . '/custom-composer.json', $siteVendor, $composer, $target) extends SiteUpdateCommand {
            public array $vendorDirs = [];
            public array $vendorEnvironment = [];
            public array $lines = [];

            public function __construct(private string $customComposer, private string $siteVendor, private string $composer, private string $target)
            {
                parent::__construct();
            }

            protected function customComposerJsonPath(): string
            {
                return $this->customComposer;
            }

            protected function siteVendorPath(): string
            {
                return $this->siteVendor;
            }

            protected function allowCustomPackageChanges(): bool
            {
                return true;
            }

            protected function composerBinaryCommand(): string
            {
                return $this->composer;
            }

            protected function composerSupportsMinimalChanges(string $composer): bool
            {
                return true;
            }

            protected function execCoreShellCommand(string $command, ?array &$output = null): int
            {
                $this->vendorEnvironment[] = getenv('COMPOSER_VENDOR_DIR');
                $config = json_decode(file_get_contents($this->target . '/composer.json'), true);
                $this->vendorDirs[] = $config['config']['vendor-dir'] ?? null;
                if ($this->composer === 'throw') {
                    throw new \RuntimeException('Composer probe failed');
                }
                $output = ['  - Locking league/csv (9.18.0)', '  - Upgrading symfony/finder (v7.4.20 => v8.1.8)'];

                return 0;
            }

            public function line($string, $style = null, $verbosity = null)
            {
                $this->lines[] = (string) $string;
            }

            public function error($string, $verbosity = null)
            {
                $this->lines[] = 'ERROR ' . $string;
            }
        };
        $before = getenv('COMPOSER_VENDOR_DIR');
        putenv($presetEnv === null ? 'COMPOSER_VENDOR_DIR' : 'COMPOSER_VENDOR_DIR=' . $presetEnv);
        try {
            $arguments = invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]);

            return [$arguments, $command, getenv('COMPOSER_VENDOR_DIR')];
        } finally {
            $after = getenv('COMPOSER_VENDOR_DIR');
            putenv($before === false ? 'COMPOSER_VENDOR_DIR' : 'COMPOSER_VENDOR_DIR=' . $before);
            expect($after)->toBe($presetEnv ?? false);
        }
    };

    try {
        // The merge plugin that reads custom/composer.json is in the vendor of the site only.
        [$arguments, $command, $after] = withoutBundledComposerOnPath(fn () => $run('composer'));
        expect($arguments)->toBe(hash_file('sha256', $target . '/composer.lock'))
            ->and($command->vendorDirs)->toBe([$siteVendor, $siteVendor])
            ->and($command->vendorEnvironment)->toBe([false, false])
            ->and(file_get_contents($target . '/composer.json'))->toBe($manifest)
            ->and($after)->toBeFalse();

        [, $command, $after] = withoutBundledComposerOnPath(fn () => $run('composer', '/elsewhere'));
        expect($after)->toBe('/elsewhere')
            ->and($command->vendorEnvironment)->toBe([false, false])
            ->and($command->vendorDirs)->toBe([$siteVendor, $siteVendor]);

        expect(fn () => $run('throw', '/elsewhere'))->toThrow(\RuntimeException::class, 'Composer probe failed');
        expect(file_get_contents($target . '/composer.json'))->toBe($manifest)
            ->and(is_file($target . '/custom/composer.json'))->toBeFalse();

        // What the bundled Composer runs on is read there too.
        [$arguments, $command] = $run(escapeshellarg(dirname(__DIR__, 3) . '/vendor/bin/composer'));
        expect($arguments)->toBeNull()
            ->and(implode("\n", $command->lines))->toContain('Composer of core/vendor runs on (symfony/finder)');

        // An archive with a vendor of its own is checked against that one.
        rename($siteVendor . '/composer/installed.json', $target . '/vendor/composer/installed.json');
        [, $command] = withoutBundledComposerOnPath(fn () => $run('composer'));
        expect($command->vendorDirs)->toBe([null, null])
            ->and($command->vendorEnvironment)->toBe([false, false])
            ->and(file_get_contents($target . '/composer.json'))->toBe($manifest);
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('make:site checks the custom packages before it replaces a single file', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');
    $update = substr($source, strpos($source, 'public function startUpdate()'));

    expect(strpos($update, 'previousVersions($customPackageNames)'))->toBeLessThan(strpos($update, '$this->downloadUpdateArchive('))
        ->and(strpos($update, '$this->preflightComposer('))->toBeLessThan(strpos($update, 'self::moveFiles('))
        ->and($update)->toContain("if (\$resolvedLock === null) {\n                self::rmdirs(\$temp_dir);\n\n                return false;");
});

test('without a standalone Composer make:site runs the copy of core/vendor through PHP', function () {
    [$workspace, $target] = preflightWorkspace();
    $script = $workspace . '/composer';
    file_put_contents($script, "#!/usr/bin/env php\n<?php\n");

    try {
        $command = siteUpdateWithoutComposer($script);
        $bundled = "'php' " . escapeshellarg($script);

        expect(invokeSiteUpdateMethod($command, 'composerInstallCommand'))->toStartWith($bundled . ' install ')
            ->and(invokeSiteUpdateMethod($command, 'composerDumpAutoloadCommand'))->toStartWith($bundled . ' dump-autoload ');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('the vendor fallback is checked as the Composer of core/vendor whatever the PHP binary is called', function () {
    [$workspace, $target] = preflightWorkspace();
    $script = $workspace . '/composer';
    file_put_contents($script, "#!/usr/bin/env php\n<?php\n");
    $drift = [' install ' => [0, "Package operations: 0 installs, 1 update, 0 removals\n  - Downgrading symfony/finder (v7.4.20 => v7.4.14)"]];

    try {
        // isBundledComposer() does not take lsphp for PHP; the fallback still counts as the vendor copy.
        $command = siteUpdateWithoutComposer($script, escapeshellarg('/opt/alt/php84/usr/bin/lsphp'), $workspace . '/custom-composer.json', $drift);
        expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, [], []]))->toBeNull()
            ->and($command->commands)->toHaveCount(1)
            ->and($command->commands[0])->toContain(' install ')->toContain('--dry-run')
            ->and(implode("\n", $command->lines))->toContain('Composer of core/vendor runs on (symfony/finder)');

        $clean = siteUpdateWithoutComposer($script, escapeshellarg('/opt/alt/php84/usr/bin/lsphp'), $workspace . '/custom-composer.json');
        expect(invokeSiteUpdateMethod($clean, 'preflightComposer', [$target, [], []]))->toBe('')
            ->and($clean->commands)->toHaveCount(1);
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('with no Composer at all make:site refuses before it replaces a single file', function () {
    [$workspace, $target] = preflightWorkspace();

    try {
        foreach ([[], ['league/csv']] as $packages) {
            $command = siteUpdateWithoutComposer(null, "'php'", $workspace . '/custom-composer.json');
            expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, $packages, []]))->toBeNull()
                ->and($command->commands)->toBe([])
                ->and(implode("\n", $command->lines))->toContain('No Composer was found')->toContain('COMPOSER_BINARY')->toContain('Nothing was changed');
        }
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});

test('an unusable Composer override leaves a site without custom packages unchanged', function (string $override) {
    $output = evoRunPhp(dirname(__DIR__, 2) . '/Fixtures/site-update-composer-override.php', [$override], $exitCode);

    expect($exitCode)->toBe(0);
    $result = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    expect($result['result'])->toBeFalse()
        ->and(implode("\n", $result['errors']))->toContain('Could not read the selected Composer version', 'Nothing was changed.')
        ->and($result['manifest'])->toBe('{"name":"fixture/current"}')
        ->and($result['siteEntries'])->toBe(['core']);
})->with(['COMPOSER_BINARY', 'COMPOSER_BIN']);

test('a Composer the shell cannot start is reported as such, not as a dependency conflict', function () {
    [$workspace, $target] = preflightWorkspace();

    try {
        foreach ([127 => 'sh: 1: /opt/composer: not found', 126 => 'sh: 1: /opt/composer: Permission denied'] as $exitCode => $text) {
            $command = preflightCommand($workspace . '/custom-composer.json', [' install ' => [$exitCode, $text], ' update ' => [$exitCode, $text]], false, escapeshellarg('/opt/composer'));
            expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))->toBeNull()
                ->and(implode("\n", $command->lines))->toContain('Composer could not be started')->toContain($text)
                ->not->toContain('could not resolve');
        }

        // A real conflict keeps its message.
        $command = preflightCommand($workspace . '/custom-composer.json', [' update ' => [2, 'Your requirements could not be resolved']], false, escapeshellarg('/opt/composer'));
        expect(invokeSiteUpdateMethod($command, 'preflightComposer', [$target, ['league/csv'], ['league/csv' => '9.18.0']]))->toBeNull()
            ->and(implode("\n", $command->lines))->toContain('could not resolve');
    } finally {
        SiteUpdateCommand::rmdirs($workspace);
    }
});
