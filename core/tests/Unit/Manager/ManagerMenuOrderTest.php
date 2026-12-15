<?php

use EvolutionCMS\Controllers\MenuOrder;
use EvolutionCMS\Core;
use EvolutionCMS\Interfaces\ManagerThemeInterface;
use EvolutionCMS\Models\SystemSetting;
use EvolutionCMS\Models\UserSetting;
use EvolutionCMS\Support\ManagerMenuOrder;
use Illuminate\Database\Capsule\Manager;

function menuOrderRow(string $id, string $parent = 'main', int $position = 1): array
{
    return [$id, $parent, $id, '#', $id, '', '', 'main', 0, $position, ''];
}

/** Ids of one menu in the order both renderers print them. */
function menuOrderIds(array $rows, string $parent = 'main'): array
{
    $rows = array_filter($rows, static fn (array $row): bool => $row[1] === $parent);
    usort($rows, static fn (array $a, array $b): int => $a[9] <=> $b[9]);

    return array_column($rows, 0);
}

function menuOrderModule(string $name, string $file): array
{
    return [md5($name) => ['id' => md5($name), 'name' => $name, 'file' => $file, 'icon' => '', 'properties' => []]];
}

/** Runs the action as a manager against in-memory settings tables. */
function menuOrderDatabase(callable $check): void
{
    $previous = UserSetting::getConnectionResolver();
    [$session, $post, $server] = [$_SESSION ?? [], $_POST, $_SERVER];
    $database = new Manager;
    $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
    $database->bootEloquent();
    $schema = $database->getConnection()->getSchemaBuilder();
    $schema->create('system_settings', function ($table) {
        $table->string('setting_name')->primary(); $table->text('setting_value')->nullable();
    });
    $schema->create('user_settings', function ($table) {
        $table->integer('user'); $table->string('setting_name'); $table->text('setting_value')->nullable();
    });

    $act = function (int $user, array $fields, bool $settings = false, string $method = 'POST', array $modules = []): array {
        $_SESSION['mgrInternalKey'] = $user;
        $_SERVER['REQUEST_METHOD'] = $method;
        $_POST = $fields;
        $core = Mockery::mock(Core::class)->makePartial();
        $core->shouldReceive('hasPermission')->with('settings')->andReturn($settings);
        $core->modulesFromFile = $modules;
        $theme = Mockery::mock(ManagerThemeInterface::class);
        $theme->shouldReceive('getCore')->andReturn($core);
        $theme->shouldReceive('getLexicon')->andReturnUsing(fn (string $key): string => $key);
        $controller = new MenuOrder($theme);
        $controller->process();

        return json_decode($controller->render(), true);
    };

    try {
        $check($act);
    } finally {
        if ($previous === null) UserSetting::unsetConnectionResolver();
        else UserSetting::setConnectionResolver($previous);
        [$_SESSION, $_POST, $_SERVER] = [$session, $post, $server];
        Mockery::close();
    }
}

it('leaves a menu without a stored order as it was', function () {
    $rows = ['a' => menuOrderRow('a', 'main', 10), 'b' => menuOrderRow('b', 'main', 20), 'x' => menuOrderRow('x', 'a')];

    expect(ManagerMenuOrder::apply($rows, [], []))->toBe($rows)
        ->and(ManagerMenuOrder::apply($rows, ['gone' => ['x']], []))->toBe($rows);
});

it('orders one menu, entries it does not know follow in their present order', function () {
    $rows = [
        'bars' => menuOrderRow('bars', 'main', 0), 'a' => menuOrderRow('a', 'main', 10), 'b' => menuOrderRow('b', 'main', 20),
        'shop' => menuOrderRow('shop', 'main', 11), 'c' => menuOrderRow('c', 'main', 30), 'x' => menuOrderRow('x', 'a', 7),
    ];
    $ordered = ManagerMenuOrder::apply($rows, ['main' => ['c', 'not installed now', 'a']], []);

    expect(menuOrderIds($ordered))->toBe(['bars', 'c', 'a', 'shop', 'b'])
        ->and($ordered['x'])->toBe($rows['x']);
});

it('keeps the place of a module whose name, and so id, changes with the manager language', function () {
    $file = dirname(__DIR__, 3) . '/custom/slang/module.php';
    $before = menuOrderModule('Multilingual', $file);
    $after = menuOrderModule('Мультимова', $file);

    $keys = ManagerMenuOrder::submittedKeys(['module' . md5('Multilingual'), 'module3'], $before);
    expect($keys)->toBe(['file:custom/slang/module.php', 'module3']);

    $rows = [menuOrderRow('module3', 'modules'), menuOrderRow('module' . md5('Мультимова'), 'modules')];
    expect(menuOrderIds(ManagerMenuOrder::apply($rows, ['modules' => $keys], $after), 'modules'))
        ->toBe(['module' . md5('Мультимова'), 'module3']);
});

it('tells two modules of one file apart', function () {
    $keys = ManagerMenuOrder::moduleKeys(
        menuOrderModule('One', '/elsewhere/shared.php') + menuOrderModule('Two', '/elsewhere/shared.php')
    );

    expect(array_unique($keys))->toHaveCount(2);
});

it('does not move entries the manager cannot see', function () {
    expect(ManagerMenuOrder::merge(['a', 'hidden', 'b', 'c'], ['c', 'a', 'b']))->toBe(['c', 'hidden', 'a', 'b'])
        ->and(ManagerMenuOrder::merge([], ['b', 'a']))->toBe(['b', 'a'])
        ->and(ManagerMenuOrder::merge(['a'], ['new', 'a']))->toBe(['new', 'a']);
});

it('accepts only a list of menu ids', function ($ids) {
    expect(ManagerMenuOrder::submittedKeys($ids, []))->toBeNull();
})->with([
    'nothing' => [null], 'no list' => ['site'], 'empty' => [[]], 'nested' => [[['site']]],
    'markup' => [['<b>']], 'quote' => [['a"b']], 'too many' => [array_map(strval(...), range(1, 501))],
]);

it('reads a damaged setting as no order', function ($value) {
    expect(ManagerMenuOrder::decode($value))->toBe([]);
})->with([null, '', 'x', '1', '{"main":"a"}', '{"main":[1,{"a":2}]}']);

it('keeps a personal order apart from the order of the site', function () {
    menuOrderDatabase(function (callable $act) {
        UserSetting::query()->insert(['user' => 5, 'setting_name' => 'manager_theme', 'setting_value' => 'default']);

        expect($act(5, ['operation' => 'save', 'parent' => 'main', 'entries' => ['bars', 'b', 'a']]))
            ->toBe(['success' => true, 'personal' => true, 'site' => false]);
        $act(5, ['operation' => 'save', 'parent' => 'tools', 'entries' => ['y', 'x']]);
        expect(ManagerMenuOrder::personal(5))->toBe(['main' => ['b', 'a'], 'tools' => ['y', 'x']])
            ->and(ManagerMenuOrder::personal(6))->toBe([]);

        expect($act(5, ['operation' => 'publish'], true))->toBe(['success' => true, 'personal' => false, 'site' => true])
            ->and(ManagerMenuOrder::site())->toBe(['main' => ['b', 'a'], 'tools' => ['y', 'x']]);

        // another manager changes one menu only, the other one keeps following the site
        $act(6, ['operation' => 'save', 'parent' => 'main', 'entries' => ['a', 'b']]);
        expect(ManagerMenuOrder::effective(ManagerMenuOrder::site(), ManagerMenuOrder::personal(6)))
            ->toBe(['main' => ['a', 'b'], 'tools' => ['y', 'x']]);

        expect($act(6, ['operation' => 'reset']))->toBe(['success' => true, 'personal' => false, 'site' => true])
            ->and($act(5, ['operation' => 'reset-site'], true)['site'])->toBeFalse()
            ->and(SystemSetting::query()->count())->toBe(0)
            ->and(UserSetting::query()->pluck('setting_value', 'setting_name')->all())->toBe(['manager_theme' => 'default']);
    });
});

it('lets only a manager with the settings permission change the order of the site', function (string $operation) {
    menuOrderDatabase(function (callable $act) use ($operation) {
        ManagerMenuOrder::storeSite(['main' => ['a', 'b']]);
        ManagerMenuOrder::storePersonal(5, ['main' => ['b', 'a']]);

        expect($act(5, ['operation' => $operation]))->toBe(['success' => false, 'message' => 'error_no_privileges'])
            ->and(ManagerMenuOrder::site())->toBe(['main' => ['a', 'b']])
            ->and(ManagerMenuOrder::personal(5))->toBe(['main' => ['b', 'a']]);
    });
})->with(['publish', 'reset-site']);

it('changes nothing by GET, without a manager or with a malformed request', function () {
    menuOrderDatabase(function (callable $act) {
        $save = ['operation' => 'save', 'parent' => 'main', 'entries' => ['b', 'a']];

        foreach ([
            $act(5, $save, true, 'GET'), $act(0, $save), $act(5, ['operation' => 'other']), $act(5, ['operation' => ['save']]),
            $act(5, ['parent' => '<b>'] + $save), $act(5, ['entries' => 'a'] + $save), $act(5, ['operation' => 'save']),
        ] as $answer) {
            expect($answer['success'])->toBeFalse();
        }
        expect(UserSetting::query()->count() + SystemSetting::query()->count())->toBe(0);
    });
});

it('applies the order to the final menu and keeps it when a user is saved', function () {
    $root = dirname(__DIR__, 4);
    $frame = (string) file_get_contents($root . '/core/src/Controllers/Frame.php');
    $user = (string) file_get_contents($root . '/core/src/Controllers/Users/EditOrNewUser.php');

    $plugins = strpos($frame, "'OnManagerMenuPrerender'");
    $order = strpos($frame, '$this->menuOrder();');
    expect($plugins)->not->toBeFalse()->and($order)->toBeGreaterThan($plugins)
        ->and(strpos($user, 'ManagerMenuOrder::personal('))->toBeLessThan(strpos($user, '\UserManager::clearSettings('))
        ->and(strpos($user, 'ManagerMenuOrder::storePersonal('))->toBeGreaterThan(strpos($user, '\UserManager::saveSettings('))
        ->and((string) file_get_contents($root . '/manager/media/script/menu-order.js'))->toContain("'X-CSRF-TOKEN'");
});

it('passes the menu order script tests', function () {
    $node = (new Symfony\Component\Process\ExecutableFinder())->find('node');
    if ($node === null) {
        $this->markTestSkipped('Node.js is not installed.');
    }

    $test = dirname(__DIR__, 4) . '/manager/media/script/tests/menu-order.test.js';
    $output = evoRunCommand(escapeshellarg($node) . ' --test ' . escapeshellarg($test) . ' 2>&1', $exitCode);

    expect($exitCode)->toBe(0, $output);
});
