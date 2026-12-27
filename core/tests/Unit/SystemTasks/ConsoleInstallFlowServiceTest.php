<?php

use EvolutionCMS\Services\SystemTasks\ConsoleInstallFlowService;

function invokeConsoleInstallFlowMethod(ConsoleInstallFlowService $service, string $method, array $args = [])
{
    $reflection = new ReflectionClass($service);
    $instanceMethod = $reflection->getMethod($method);

    return $instanceMethod->invokeArgs($service, $args);
}

test('buildArtisanProcessArguments preserves positional args flags and key value options', function () {
    if (!defined('EVO_CORE_PATH')) {
        define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');
    }

    $service = new ConsoleInstallFlowService();

    $arguments = invokeConsoleInstallFlowMethod($service, 'buildArtisanProcessArguments', [
        'package:installrequire',
        [
            'key' => 'evolution-cms/ecodemirror',
            'value' => 'dev-main',
            '--ansi' => true,
            '--profile' => false,
            '--provider' => 'Vendor\\Package\\ServiceProvider',
        ],
    ]);

    // EVO_CORE_PATH is built from __DIR__, which is backslashed on Windows, so
    // the path arrives as "C:\...\core/artisan". Which separator the host uses
    // is not what this test is about - Symfony's Process takes either.
    $artisanPath = str_replace('\\', '/', $arguments[1]);

    expect($arguments[0])->toBe(PHP_BINARY)
        ->and($artisanPath)->toEndWith('/core/artisan')
        ->and($arguments[2])->toBe('package:installrequire')
        ->and($arguments)->toContain('evolution-cms/ecodemirror')
        ->and($arguments)->toContain('dev-main')
        ->and($arguments)->toContain('--ansi')
        ->and($arguments)->toContain('--provider=Vendor\\Package\\ServiceProvider')
        ->and($arguments)->not->toContain('--profile');
});

test('extractProviders merges laravel and evolution providers without duplicates', function () {
    $service = new ConsoleInstallFlowService();

    $providers = invokeConsoleInstallFlowMethod($service, 'extractProviders', [[
        'extra' => [
            'laravel' => [
                'providers' => [
                    'Vendor\\Package\\PrimaryServiceProvider',
                ],
            ],
            'evolution' => [
                'providers' => [
                    'Vendor\\Package\\PrimaryServiceProvider',
                    'Vendor\\Package\\SecondaryServiceProvider',
                ],
            ],
        ],
    ]]);

    expect($providers)->toBe([
        'Vendor\\Package\\PrimaryServiceProvider',
        'Vendor\\Package\\SecondaryServiceProvider',
    ]);
});

test('summarizeOutput reads the failure from the tail when asked', function () {
    $service = new ConsoleInstallFlowService();

    $output = implode("\n", [
        'Evolution CMS 3.5.8',
        'Lock file operations: 1 install, 62 updates, 0 removals',
        '  - Upgrading composer/ca-bundle (1.5.13 => 1.5.14)',
        'Your requirements could not be resolved to an installable set of packages.',
        '  - elcreator/aimage 1.0.0 requires ext-imagick * -> it is missing from your system.',
    ]);

    expect(invokeConsoleInstallFlowMethod($service, 'summarizeOutput', [$output]))
        ->toStartWith('Lock file operations')
        ->and(invokeConsoleInstallFlowMethod($service, 'summarizeOutput', [$output, true]))
        ->toContain('ext-imagick');
});

/**
 * Flow service that records the artisan commands it would run instead of running them.
 */
final class RecordingConsoleInstallFlowService extends ConsoleInstallFlowService
{
    public array $commands = [];

    protected function runArtisanCommand($command, array $arguments, $step, $progress, $message, ?callable $report = null)
    {
        $this->commands[] = [$command, $arguments];
    }

    protected function getPublishProviders($packageName)
    {
        return [];
    }
}

function installRequireArgumentsFor(array $payload): array
{
    if (!defined('EVO_CORE_PATH')) {
        define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');
    }

    $task = new \EvolutionCMS\Models\SystemCliTask();
    $task->target = $payload['composer_name'];
    $task->requested_version = $payload['resolved_version'];
    $task->payload_json = $payload;

    $service = new RecordingConsoleInstallFlowService();
    $service->execute($task);

    return $service->commands[0][1];
}

test('an uploaded archive is installed without updating installed dependencies', function () {
    $arguments = installRequireArgumentsFor([
        'composer_name' => 'evodemo/hello-evo',
        'resolved_version' => '1.0.0',
        'composer_version' => '1.0.0',
        'source_kind' => 'artifact',
    ]);

    expect($arguments['key'])->toBe('evodemo/hello-evo')
        ->and($arguments['value'])->toBe('1.0.0')
        ->and($arguments['--keep-dependencies'])->toBeTrue();
});

test('a catalog package still updates its dependencies', function () {
    $arguments = installRequireArgumentsFor([
        'composer_name' => 'seiger/sgallery',
        'resolved_version' => 'v1.5.2',
        'composer_version' => 'v1.5.2',
        'source_kind' => 'console',
    ]);

    expect($arguments['--keep-dependencies'])->toBeFalse();
});

test('a console install runs artisan without the quiet verbosity of its worker', function () {
    if (!defined('EVO_CORE_PATH')) {
        define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');
    }
    $service = new class extends ConsoleInstallFlowService {
        protected function buildArtisanProcessArguments($command, array $arguments)
        {
            return [PHP_BINARY, '-r', 'echo getenv("SHELL_VERBOSITY") === false ? "SHELL_VERBOSITY: not inherited." : "SHELL_VERBOSITY: " . getenv("SHELL_VERBOSITY");'];
        }
    };
    $messages = [];
    $report = function ($step, $progress, $message) use (&$messages) {
        $messages[] = $message;
    };

    evoUnderQuietArtisan(fn () => invokeConsoleInstallFlowMethod($service, 'runArtisanCommand', ['package:test', [], 'install', 50, 'Running', $report]));

    expect($messages)->toContain('SHELL_VERBOSITY: not inherited.');
});

test('an allowed remedy reaches package:installrequire as options', function () {
    $payload = ['composer_name' => 'acme/new', 'resolved_version' => '0.2.1'];
    $service = new ConsoleInstallFlowService();

    $plain = invokeConsoleInstallFlowMethod($service, 'buildArtisanProcessArguments', ['package:installrequire', installRequireArgumentsFor($payload)]);
    $allowed = invokeConsoleInstallFlowMethod($service, 'buildArtisanProcessArguments', ['package:installrequire', installRequireArgumentsFor($payload + [
        'composer_replace' => ['acme/old', 'acme/older'],
        'composer_all_dependencies' => true,
    ])]);

    expect(preg_grep('~^--(replace|with-all)~', $plain))->toBe([])
        ->and(array_values(preg_grep('~^--(replace|with-all)~', $allowed)))->toBe(['--replace=acme/old', '--replace=acme/older', '--with-all-dependencies']);
});

test('a refused install names the problem Composer reported, not the end of the rollback', function () {
    if (!defined('EVO_CORE_PATH')) {
        define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');
    }
    $problem = 'Root composer.json requires acme/new 0.5.0, it is satisfiable by acme/new[0.5.0] from composer repo (https://repo.packagist.org)'
        . ' but acme/new[' . str_repeat('dev-some-branch, ', 20) . '0.1.0] from vcs repo (github https://github.com/acme/fork) has higher repository priority.';
    $output = implode("\n", [
        'Updating dependencies',
        'Your requirements could not be resolved to an installable set of packages.',
        '',
        '  Problem 1',
        '    - ' . $problem,
        '',
        'Use the option --with-all-dependencies (-W) to allow upgrades, downgrades and removals for packages currently locked to specific versions.',
        'Composer update failed; restoring the previous dependencies.',
        'Nothing to install, update or remove',
        ...array_fill(0, 60, 'Package acme/lib is still discovered because it is required by acme/site.'),
        'Use the `composer fund` command to find out more!',
    ]);
    $service = new class extends ConsoleInstallFlowService {
        public string $output = '';

        protected function buildArtisanProcessArguments($command, array $arguments)
        {
            return [PHP_BINARY, '-r', 'echo base64_decode($argv[1]); exit(2);', base64_encode($this->output)];
        }
    };
    $service->output = $output;

    try {
        invokeConsoleInstallFlowMethod($service, 'runArtisanCommand', ['package:installrequire', ['key' => 'acme/new'], 'install_require', 30, 'Running']);
        $message = '';
    } catch (RuntimeException $exception) {
        $message = $exception->getMessage();
    }

    expect($message)->toBe('package:installrequire failed with exit code 2. Problem 1 - ' . $problem);
});
