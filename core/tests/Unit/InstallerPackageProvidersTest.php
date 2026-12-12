<?php

/*
 * The installer boots the CMS before it creates a table. A package provider that reads its settings
 * while it boots, as sLang does, ended a new install with "Table 'evo_system_settings' doesn't exist".
 */

use EvolutionCMS\Core;
use Illuminate\Config\Repository;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

/**
 * The installer's view: the core declares InstallerCoreProbe, a package adds InstallerPackageProbe.
 */
class InstallerProvidersCore extends Core
{
    public bool $tables = false;

    public function __construct(public string $manifestFile)
    {
        $this->instance('events', new Dispatcher($this));
        $this->instance('config', new Repository(['app' => ['providers' => [
            'Core_Probe' => InstallerCoreProbe::class,
            'sPackage' => InstallerPackageProbe::class,
        ]]]));
    }

    public function getCachedServicesPath()
    {
        return $this->manifestFile;
    }

    protected function runsInstaller(): bool
    {
        return true;
    }

    protected function coreProviders(): array
    {
        return ['Core_Probe' => InstallerCoreProbe::class];
    }

    protected function hasCmsTables(): bool
    {
        return $this->tables;
    }
}

class InstallerCoreProbe extends ServiceProvider
{
    public function register(): void
    {
        $this->app->instance('core-registered', true);
    }
}

class InstallerPackageProbe extends ServiceProvider
{
    public function register(): void
    {
        $this->app->instance('package-registered', true);
    }
}

test('the installer of a new site registers the core providers and leaves package ones for later', function () {
    $app = new InstallerProvidersCore(sys_get_temp_dir() . '/evo-manifest-' . bin2hex(random_bytes(6)) . '.php');
    try {
        $app->registerConfiguredProviders();

        expect($app->bound('core-registered'))->toBeTrue()
            ->and($app->bound('package-registered'))->toBeFalse();
    } finally {
        @unlink($app->manifestFile);
    }
});

test('the installer updating a site registers package providers as well', function () {
    $app = new InstallerProvidersCore(sys_get_temp_dir() . '/evo-manifest-' . bin2hex(random_bytes(6)) . '.php');
    $app->tables = true;
    try {
        $app->registerConfiguredProviders();

        expect($app->bound('core-registered'))->toBeTrue()
            ->and($app->bound('package-registered'))->toBeTrue()
            ->and($app->getProviders(InstallerCoreProbe::class))->toHaveCount(1);
    } finally {
        @unlink($app->manifestFile);
    }
});

test('an installer without a database connection finds no CMS tables', function () {
    $core = (new ReflectionClass(Core::class))->newInstanceWithoutConstructor();

    expect((new ReflectionMethod($core, 'hasCmsTables'))->invoke($core))->toBeFalse();
});

test('both installers register package providers before the migrate that runs their migrations', function (string $file, string $call) {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/' . $file);
    $register = strpos($source, $call);
    $migrate = strrpos($source, "Console::call('migrate', ['--force' => true]);");

    expect($register)->not->toBeFalse()
        ->and($register)->toBeLessThan($migrate)
        ->and(strrpos($source, "seed('install');"))->toBeLessThan($register);
})->with([
    'console' => ['install/cli-install.php', '$this->evo->registerConfiguredProviders();'],
    'web' => ['install/src/controllers/install.php', 'evo()->registerConfiguredProviders();'],
]);
