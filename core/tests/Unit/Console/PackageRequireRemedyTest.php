<?php

use EvolutionCMS\Console\Packages\InstallPackageRequireCommand;
use EvolutionCMS\Support\ComposerRemedy;
use ExecWithFallback\ExecWithFallback;
use Illuminate\Container\Container;
use Symfony\Component\Console\Tester\CommandTester;

if (!defined('EVO_CORE_PATH')) {
    define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');
}

final class PackageRemedyTestContainer extends Container
{
    public function runningUnitTests(): bool
    {
        return true;
    }
}

/**
 * Install command that runs the real Composer of core/vendor in a project of its own.
 *
 * custom/composer.json is the root composer.json of that project, and its packages are
 * metapackages described in it, so nothing is downloaded and every message is Composer's own.
 */
final class RemedyPackageRequireCommand extends InstallPackageRequireCommand
{
    public string $project = '';
    public array $commands = [];
    public bool $bundled = false;
    public bool $processes = true;

    protected function execCoreShellCommand(string $command, ?array &$output = null): int
    {
        $this->commands[] = $command;
        $output = [];
        $exitCode = 1;
        ExecWithFallback::exec((PHP_OS_FAMILY === 'Windows' ? 'cd /d ' : 'cd ') . escapeshellarg($this->project) . ' && ' . $command . ' 2>&1', $output, $exitCode);

        return $exitCode;
    }

    protected function composerProcessCommand(): ?string
    {
        return $this->processes ? escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(EVO_CORE_PATH . 'vendor/composer/composer/bin/composer') : null;
    }

    protected function bundledRuntimeChanges(string $composerCommand, string $output): array
    {
        return $this->bundled ? parent::bundledRuntimeChanges($composerCommand, $output) : [];
    }

    protected function applicationBoots(): bool
    {
        return true;
    }
}

/**
 * @param array<int, array> $packages Packages Composer can choose from.
 * @param array<string, string> $require What the site requires and has installed.
 */
function remedyProject(array $packages, array $require): RemedyPackageRequireCommand
{
    $project = sys_get_temp_dir() . '/evo-remedy-' . bin2hex(random_bytes(6));
    mkdir($project);
    file_put_contents($project . '/composer.json', json_encode([
        'name' => 'evolutioncms/custom',
        'repositories' => [
            ['type' => 'package', 'package' => array_map(static fn (array $package) => $package + ['type' => 'metapackage'], $packages)],
            ['packagist.org' => false],
        ],
        'require' => (object) $require,
    ]));

    $command = new RemedyPackageRequireCommand();
    $command->project = $project;
    $command->setLaravel(new PackageRemedyTestContainer());
    foreach (['composer' => '/composer.json', 'composerLock' => '/composer.lock', 'installedJson' => '/vendor/composer/installed.json'] as $property => $file) {
        (new ReflectionProperty(InstallPackageRequireCommand::class, $property))->setValue($command, $project . $file);
    }

    $output = [];
    $exitCode = 1;
    ExecWithFallback::exec((PHP_OS_FAMILY === 'Windows' ? 'cd /d ' : 'cd ') . escapeshellarg($project) . ' && ' . escapeshellarg(PHP_BINARY) . ' '
        . escapeshellarg(EVO_CORE_PATH . 'vendor/composer/composer/bin/composer') . ' update --no-interaction 2>&1', $output, $exitCode);
    expect($exitCode)->toBe(0, implode("\n", $output));

    return $command;
}

/**
 * @return array{0: int, 1: string, 2: array|null} Exit code, output without the remedy, the remedy.
 */
function runRemedyInstall(RemedyPackageRequireCommand $command, array $input): array
{
    $tester = new CommandTester($command);
    $exitCode = $tester->execute($input + ['--report-remedy' => true]);

    return [$exitCode, ...ComposerRemedy::extract($tester->getDisplay(true))];
}

function remedyLock(RemedyPackageRequireCommand $command): array
{
    $lock = json_decode((string) file_get_contents($command->project . '/composer.lock'), true);

    return array_column($lock['packages'], 'version', 'name');
}

afterEach(function () {
    foreach (glob(sys_get_temp_dir() . '/evo-remedy-*') ?: [] as $project) {
        (new \Illuminate\Filesystem\Filesystem())->deleteDirectory($project);
    }
});

test('a renamed package is offered as a replacement and replaces the old one once allowed', function (array $new) {
    $packages = [
        ['name' => 'acme/old', 'version' => '0.1.0'],
        ['name' => 'acme/new', 'version' => '0.2.1'] + $new,
    ];
    $command = remedyProject($packages, ['acme/old' => '0.1.0']);
    $before = file_get_contents($command->project . '/composer.json');

    [$exitCode, $output, $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '0.2.1']);

    expect($exitCode)->not->toBe(0)
        ->and($output)->toContain('could not be resolved')
        ->and($remedy)->toBe([
            'replace' => ['acme/old'],
            'all_dependencies' => false,
            'changes' => [['name' => 'acme/old', 'op' => 'remove', 'from' => '0.1.0', 'to' => '']],
        ])
        // nothing is applied without consent
        ->and(file_get_contents($command->project . '/composer.json'))->toBe($before)
        ->and(remedyLock($command))->toBe(['acme/old' => '0.1.0']);

    [$exitCode, , $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '0.2.1', '--replace' => ['acme/old']]);

    expect($exitCode)->toBe(0)
        ->and($remedy)->toBeNull()
        ->and(json_decode(file_get_contents($command->project . '/composer.json'), true)['require'])->toBe(['acme/new' => '0.2.1'])
        ->and(remedyLock($command))->toBe(['acme/new' => '0.2.1']);
})->with([
    'conflicts with every version' => [['conflict' => ['acme/old' => '*']]],
    'replaces it' => [['replace' => ['acme/old' => 'self.version']]],
]);

test('a package that can stay at another version is not offered for removal', function () {
    $command = remedyProject([
        ['name' => 'acme/old', 'version' => '1.0.0'],
        ['name' => 'acme/old', 'version' => '2.0.0'],
        ['name' => 'acme/new', 'version' => '1.0.0', 'conflict' => ['acme/old' => '<2.0']],
    ], ['acme/old' => '1.0.0']);

    [$exitCode, $output, $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0']);

    expect($exitCode)->not->toBe(0)
        ->and($remedy)->toBeNull()
        ->and($output)->toContain('Install acme/old 2.0.0 first.');
});

test('each of two conflicting packages is checked apart from the other', function (string $conflict, ?array $replace) {
    $command = remedyProject([
        ['name' => 'acme/first', 'version' => '1.0.0'],
        ['name' => 'acme/first', 'version' => '2.0.0'],
        ['name' => 'acme/second', 'version' => '1.0.0'],
        ['name' => 'acme/new', 'version' => '1.0.0', 'conflict' => ['acme/first' => $conflict, 'acme/second' => '*']],
    ], ['acme/first' => '1.0.0', 'acme/second' => '1.0.0']);

    [, $output, $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0']);

    if ($replace === null) {
        expect($remedy)->toBeNull()
            ->and($output)->toContain('Install acme/first 2.0.0 first.');
    } else {
        expect($remedy['replace'])->toEqualCanonicalizing($replace);
    }
})->with([
    'the first can stay at another version' => ['<2.0', null],
    'neither can stay' => ['*', ['acme/first', 'acme/second']],
]);

test('a package another one still needs is not offered for removal', function () {
    $command = remedyProject([
        ['name' => 'acme/old', 'version' => '1.0.0'],
        ['name' => 'acme/user', 'version' => '1.0.0', 'require' => ['acme/old' => '*']],
        ['name' => 'acme/new', 'version' => '1.0.0', 'conflict' => ['acme/old' => '*']],
    ], ['acme/old' => '1.0.0', 'acme/user' => '1.0.0']);

    [, , $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0']);

    // giving up acme/user as well was not asked for by any conflict
    expect($remedy)->toBeNull();
});

/**
 * acme/new needs acme/lib 2, which the site requires itself (^1 || ^2) and has locked at 1.
 */
function lockedDependencyProject(string $library = 'acme/lib'): RemedyPackageRequireCommand
{
    $command = remedyProject([['name' => $library, 'version' => '1.0.0']], [$library => '^1.0 || ^2.0']);
    $json = json_decode(file_get_contents($command->project . '/composer.json'), true);
    array_push(
        $json['repositories'][0]['package'],
        ['name' => $library, 'version' => '2.0.0', 'type' => 'metapackage'],
        ['name' => 'acme/new', 'version' => '1.0.0', 'type' => 'metapackage', 'require' => [$library => '^2.0']]
    );
    file_put_contents($command->project . '/composer.json', json_encode($json));

    return $command;
}

test('with-all-dependencies is offered when Composer asks for it and used once allowed', function () {
    $command = lockedDependencyProject();

    [$exitCode, $output, $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0']);

    expect($exitCode)->not->toBe(0)
        ->and($output)->toContain('Use the option --with-all-dependencies (-W)')
        ->and($remedy)->toBe([
            'replace' => [],
            'all_dependencies' => true,
            'changes' => [['name' => 'acme/lib', 'op' => 'change', 'from' => '1.0.0', 'to' => '2.0.0']],
        ])
        ->and(remedyLock($command))->toBe(['acme/lib' => '1.0.0']);

    [$exitCode] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0', '--with-all-dependencies' => true]);

    expect($exitCode)->toBe(0)
        ->and(remedyLock($command))->toBe(['acme/lib' => '2.0.0', 'acme/new' => '1.0.0']);
});

test('the Composer of core/vendor may not change its own packages, offered or allowed', function () {
    $command = lockedDependencyProject('symfony/console');
    $command->bundled = true;

    [, $output, $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0']);
    expect($remedy)->toBeNull()
        ->and($output)->toContain('Install a standalone Composer and retry.');

    [$exitCode, $output] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0', '--with-all-dependencies' => true]);
    expect($exitCode)->not->toBe(0)
        ->and($output)->toContain('Install a standalone Composer and retry.')
        ->and(remedyLock($command))->toBe(['symfony/console' => '1.0.0']);
});

test('the Composer of core/vendor does not update after a failed dry run', function () {
    $command = remedyProject([
        ['name' => 'acme/old', 'version' => '0.1.0'],
        ['name' => 'acme/new', 'version' => '0.2.1', 'conflict' => ['acme/old' => '*']],
    ], ['acme/old' => '0.1.0']);

    [$exitCode, $output, $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '0.2.1', '--with-all-dependencies' => true]);

    $updates = array_filter($command->commands, static fn (string $line) => preg_match('~\bcomposer\W+update\b~', $line) === 1);
    expect($exitCode)->toBe(1)
        ->and($output)->toContain('The Composer dry run failed, so nothing was changed.')
        ->and($updates)->not->toBeEmpty()
        ->and(array_filter($updates, static fn (string $line) => !str_contains($line, '--dry-run')))->toBe([])
        // what is still missing is offered all the same
        ->and($remedy['replace'])->toBe(['acme/old'])
        ->and($remedy['all_dependencies'])->toBeTrue()
        ->and(remedyLock($command))->toBe(['acme/old' => '0.1.0']);
});

test('neither consent runs Composer inside the current process', function (array $consent) {
    $command = remedyProject([
        ['name' => 'acme/old', 'version' => '0.1.0'],
        ['name' => 'acme/new', 'version' => '0.2.1', 'conflict' => ['acme/old' => '*']],
    ], ['acme/old' => '0.1.0']);
    $command->processes = false;

    [$exitCode, $output] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '0.2.1'] + $consent);

    expect($exitCode)->toBe(1)
        ->and($output)->toContain('needs a separate Composer process')
        ->and(remedyLock($command))->toBe(['acme/old' => '0.1.0']);
})->with([
    'replace' => [['--replace' => ['acme/old']]],
    'with-all-dependencies' => [['--with-all-dependencies' => true]],
]);

test('the console names the command that allows the remedy', function () {
    $command = remedyProject([
        ['name' => 'acme/old', 'version' => '0.1.0'],
        ['name' => 'acme/new', 'version' => '0.2.1', 'conflict' => ['acme/old' => '*']],
    ], ['acme/old' => '0.1.0']);
    $tester = new CommandTester($command);
    $tester->execute(['key' => 'acme/new', 'value' => '0.2.1']);

    expect($tester->getDisplay())->toContain('acme/old 0.1.0 would be removed')
        ->and($tester->getDisplay())->toContain('--replace=acme/old')
        ->and($tester->getDisplay())->not->toContain('[composer-remedy]');
});

test('a refusal that is not about packages offers nothing', function () {
    $command = remedyProject([['name' => 'acme/new', 'version' => '1.0.0', 'require' => ['ext-evo-missing' => '*']]], []);

    [$exitCode, , $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0']);

    expect($exitCode)->not->toBe(0)
        ->and($remedy)->toBeNull();
});

test('a version hidden by another repository of the site offers nothing', function () {
    $command = remedyProject([['name' => 'acme/new', 'version' => '0.1.0']], ['acme/new' => '*']);
    $file = $command->project . '/composer.json';
    $json = json_decode(file_get_contents($file), true);
    // The first repository that has the package wins, whatever versions the next one offers.
    array_splice($json['repositories'], 1, 0, [['type' => 'package', 'package' => [['name' => 'acme/new', 'version' => '0.5.0', 'type' => 'metapackage']]]]);
    file_put_contents($file, json_encode($json));

    [$exitCode, $output, $remedy] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '0.5.0']);

    expect($exitCode)->not->toBe(0)
        ->and($output)->toContain('higher repository priority')
        ->and($remedy)->toBeNull()
        ->and(remedyLock($command))->toBe(['acme/new' => '0.1.0']);
});

test('replace refuses anything but another package name', function (string $package) {
    $command = remedyProject([['name' => 'acme/new', 'version' => '1.0.0']], []);

    [$exitCode] = runRemedyInstall($command, ['key' => 'acme/new', 'value' => '1.0.0', '--replace' => [$package]]);

    expect($exitCode)->toBe(1)
        ->and(remedyLock($command))->toBe([]);
})->with(['acme/new', 'php', '--no-plugins', 'acme/old; id']);
