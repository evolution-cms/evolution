<?php

use EvolutionCMS\Core;
use EvolutionCMS\Support\ExtensionElements;
use EvolutionCMS\Support\ModuleAccess;
use Illuminate\Events\Dispatcher;

/*
 * Snippets, chunks, modules and event listeners that extensions register from code have no database
 * row, so the Elements page left them out although the site used them.
 */

function extensionPackageDir(): string
{
    $dir = sys_get_temp_dir() . '/evo-extension-elements-' . getmypid();
    if (!is_dir($dir . '/plugins')) {
        mkdir($dir . '/plugins', 0777, true);
        file_put_contents($dir . '/composer.json', '{"name": "acme/shop"}');
        file_put_contents($dir . '/module.php', '<?php');
        file_put_contents($dir . '/plugins/shopPlugin.php', '<?php
            $events->listen("evolution.OnDocFormSave", function () {});
            $events->listen("evolution.OnPageNotFound", function () {});
            $events->listen("eloquent.saved: Foo", function () {});');
    }

    return $dir;
}

function extensionCore(array $elements = [], array $modules = []): Core
{
    $core = (new ReflectionClass(Core::class))->newInstanceWithoutConstructor();
    $core->elementsFromCode = $elements + ['snippet' => [], 'chunk' => []];
    $core->modulesFromFile = $modules;

    return $core;
}

function extensionModules(): array
{
    $file = extensionPackageDir() . '/module.php';

    return [
        'b2' => ['id' => 'b2', 'name' => 'Report', 'file' => $file, 'icon' => '', 'properties' => []],
        'a1' => ['id' => 'a1', 'name' => 'aFina', 'file' => $file, 'icon' => 'tabler-box', 'properties' => ['routes' => $file, 'hidden' => false]],
        'c3' => ['id' => 'c3', 'name' => 'Internal', 'file' => $file, 'icon' => '', 'properties' => ['hidden' => true]],
        'd4' => ['id' => 'd4', 'name' => 'Audit', 'file' => $file, 'icon' => '', 'properties' => ['roles' => [3]]],
    ];
}

afterAll(function () {
    $dir = extensionPackageDir();
    array_map('unlink', [$dir . '/plugins/shopPlugin.php', $dir . '/module.php', $dir . '/composer.json']);
    rmdir($dir . '/plugins');
    rmdir($dir);
});

it('lists the modules a role may open, without hidden ones', function () {
    $names = static fn (int $role): array => ExtensionElements::modules(extensionCore([], extensionModules()), $role, true, 'tok')
        ->pluck('name')->all();

    expect($names(2))->toBe(['aFina', 'Report'])
        ->and($names(3))->toBe(['aFina', 'Audit', 'Report'])
        ->and($names(ModuleAccess::ADMIN_ROLE))->toBe(['aFina', 'Audit', 'Report']);
});

it('links a routing module to its routes and any other to the tokenised run action', function () {
    $urls = ExtensionElements::modules(extensionCore([], extensionModules()), 2, true, 'tok')->pluck('url', 'name')->all();

    expect($urls)->toBe(['aFina' => 'modules/a1', 'Report' => 'index.php?a=112&_token=tok&id=b2']);
});

it('gives no module link to a manager who may not run modules', function () {
    $urls = ExtensionElements::modules(extensionCore([], extensionModules()), 2, false, 'tok')->pluck('url')->unique()->all();

    expect($urls)->toBe(['']);
});

it('lists registered snippets and chunks by name with their package', function () {
    $file = extensionPackageDir() . '/module.php';
    $core = extensionCore(['snippet' => ['shop#Cart' => $file, 'Basket' => $file], 'chunk' => ['shop_card' => $file]]);

    expect(ExtensionElements::snippets($core)->pluck('description', 'name')->all())
        ->toBe(['Basket' => 'acme/shop', 'shop#Cart' => 'acme/shop'])
        ->and(ExtensionElements::chunks($core)->pluck('name')->all())->toBe(['shop_card'])
        ->and(ExtensionElements::snippets($core)->pluck('url')->unique()->all())->toBe(['']);
});

it('leaves out the helpers of the manager theme and the core', function () {
    $core = extensionCore(['snippet' => [
        '#hasPermission' => EVO_MANAGER_PATH . 'media/style/default/style.php',
        '#core' => EVO_CORE_PATH . 'src/Core.php',
    ]]);

    expect(ExtensionElements::snippets($core)->all())->toBe([]);
});

it('shows a file of event listeners as one plugin with its events', function () {
    $events = new Dispatcher();
    require extensionPackageDir() . '/plugins/shopPlugin.php';

    expect(ExtensionElements::plugins($events->getRawListeners())->all())->toBe([[
        'name' => 'shopPlugin',
        'description' => 'acme/shop: OnDocFormSave, OnPageNotFound',
        'icon' => '',
        'url' => '',
    ]]);
});

it('reads every kind of listener and survives one that is gone', function () {
    $plugins = ExtensionElements::plugins(['evolution.OnWebPageInit' => [
        Dispatcher::class . '@dispatch',
        [Dispatcher::class, 'listen'],
        [new Dispatcher(), 'listen'],
        'Acme\Missing@handle',
    ]]);

    expect($plugins->pluck('name')->all())->toBe(['Dispatcher'])
        ->and($plugins[0]['description'])->toBe('illuminate/events: OnWebPageInit');
});

it('names a file outside any package by its path below the site', function () {
    expect(ExtensionElements::packageOf(EVO_CORE_PATH . 'functions/helper.php'))->toBe('functions/helper.php')
        ->and(ExtensionElements::packageOf(''))->toBe('')
        ->and(ExtensionElements::packageOf('/no/such/file.php'))->toBe('');
});

it('notes which file registered an element, in the manager only', function () {
    foreach ([true, false] as $backend) {
        $core = new class($backend) extends Core {
            public function __construct(private bool $backend)
            {
            }

            public function isBackend()
            {
                return $this->backend;
            }
        };
        $core->elementsFromCode = ['snippet' => [], 'chunk' => []];
        $core->addSnippet('Cart', 'return 1;', 'shop#');
        $core->addChunk('card', '<div></div>', '');

        expect($core->elementsFromCode)->toBe($backend
            ? ['snippet' => ['shop#Cart' => __FILE__], 'chunk' => ['card' => __FILE__]]
            : ['snippet' => [], 'chunk' => []]);
    }
});

it('shows the group in every tab whose elements can come from code', function () {
    $root = dirname(__DIR__, 4);

    foreach (['Modules', 'Snippets', 'Chunks', 'Plugins'] as $tab) {
        expect((string) file_get_contents($root . '/core/src/Controllers/Resources/' . $tab . '.php'))->toContain("'extensionItems' =>")
            ->and((string) file_get_contents($root . '/manager/views/page/resources/' . strtolower($tab) . '.blade.php'))
            ->toContain('page.resources.helper.extensionItems');
    }

    // nothing to edit, disable or delete without a database row
    $row = (string) file_get_contents($root . '/manager/views/page/resources/helper/extensionItems.blade.php');
    expect($row)->not->toContain('makeUrl(')->and($row)->not->toContain('actionDisableElement')->and($row)->not->toContain('{!!');
});
