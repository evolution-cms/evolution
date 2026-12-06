<?php

use EvolutionCMS\Support\ServerOffset;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Facade;

beforeEach(function () {
    $this->facadeApplication = Facade::getFacadeApplication();
});

afterEach(function () {
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($this->facadeApplication);
});

/** SQLite tables with the stored times ServerOffset rewrites, and the facades a migration uses. */
function serverOffsetDatabase(): Capsule
{
    $capsule = new Capsule();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => 'evo_']);
    $capsule->setAsGlobal();
    $container = $capsule->getContainer();
    $container->instance('db', $capsule->getDatabaseManager());
    $container->bind('db.schema', fn () => $capsule->getConnection()->getSchemaBuilder());
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($container);

    $schema = $capsule->getConnection()->getSchemaBuilder();
    $schema->create('site_content', function (Blueprint $table) {
        $table->increments('id');
        foreach (['createdon', 'editedon', 'publishedon', 'pub_date', 'unpub_date', 'deletedon'] as $column) {
            $table->integer($column)->default(0);
        }
    });
    $schema->create('site_snippets', function (Blueprint $table) {
        $table->increments('id');
        $table->integer('createdon')->default(0);
        $table->integer('editedon')->default(0);
    });
    $schema->create('event_log', function (Blueprint $table) {
        $table->increments('id');
        $table->integer('createdon')->default(0);
    });
    $schema->create('system_settings', function (Blueprint $table) {
        $table->string('setting_name', 50)->primary();
        $table->text('setting_value');
    });

    return $capsule;
}

test('an empty or missing value is automatic, anything else seconds from UTC', function () {
    expect(ServerOffset::isAutomatic(''))->toBeTrue()
        ->and(ServerOffset::isAutomatic('  '))->toBeTrue()
        ->and(ServerOffset::isAutomatic(null))->toBeTrue()
        ->and(ServerOffset::isAutomatic('0'))->toBeFalse()
        ->and(ServerOffset::isAutomatic(0))->toBeFalse()
        ->and(ServerOffset::isAutomatic('3600'))->toBeFalse()
        ->and(ServerOffset::seconds(''))->toBe(0)
        ->and(ServerOffset::seconds('-7200'))->toBe(-7200)
        ->and(ServerOffset::timezone(true, 'Europe/Prague'))->toBe('Europe/Prague')
        ->and(ServerOffset::timezone(false, 'Europe/Prague'))->toBe('UTC');
});

test('the wall clock helpers keep the time of day across daylight saving time', function () {
    $winter = gmmktime(10, 0, 0, 1, 15, 2027);
    $summer = gmmktime(10, 0, 0, 7, 15, 2027);

    // 10:00 typed under a numeric offset is 10:00 in Prague: 09:00 UTC in winter, 08:00 UTC in summer
    expect(ServerOffset::utcWallClockIn($winter, 'Europe/Prague'))->toBe(gmmktime(9, 0, 0, 1, 15, 2027))
        ->and(ServerOffset::utcWallClockIn($summer, 'Europe/Prague'))->toBe(gmmktime(8, 0, 0, 7, 15, 2027))
        ->and(ServerOffset::wallClockAsUtc(gmmktime(8, 0, 0, 7, 15, 2027), 'Europe/Prague'))->toBe($summer);
});

test('switching from a number to automatic takes the offset out of the event log and keeps typed wall clocks', function () {
    $capsule = serverOffsetDatabase();
    $db = $capsule->getConnection();
    $created = gmmktime(12, 0, 0, 11, 1, 2026) + 3600;
    $db->table('site_content')->insert([
        ['createdon' => $created, 'editedon' => $created + 60, 'publishedon' => $created, 'pub_date' => gmmktime(10, 0, 0, 1, 15, 2027),
            'unpub_date' => gmmktime(10, 0, 0, 7, 15, 2027), 'deletedon' => 1700000000],
        ['createdon' => $created, 'editedon' => 0, 'publishedon' => 0, 'pub_date' => 0, 'unpub_date' => 0, 'deletedon' => 0],
    ]);
    $db->table('site_snippets')->insert(['createdon' => $created, 'editedon' => $created]);
    $db->table('event_log')->insert(['createdon' => $created]);
    $before = [
        'content' => $db->table('site_content')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
        'snippets' => $db->table('site_snippets')->get()->map(fn ($row) => (array) $row)->all(),
        'events' => $db->table('event_log')->get()->map(fn ($row) => (array) $row)->all(),
    ];

    expect(ServerOffset::convertStoredTimes($db, '3600', '', 'Europe/Prague'))->toBeGreaterThan(0);

    $first = (array) $db->table('site_content')->find(1);
    $second = (array) $db->table('site_content')->find(2);
    // document and element times hold plain time() as well as offset times: left as they are
    expect($first['createdon'])->toBe($created)
        ->and($first['editedon'])->toBe($created + 60)
        ->and($first['publishedon'])->toBe($created)
        // typed times keep their wall clock in the site timezone, daylight saving time included
        ->and($first['pub_date'])->toBe(gmmktime(9, 0, 0, 1, 15, 2027))
        ->and($first['unpub_date'])->toBe(gmmktime(8, 0, 0, 7, 15, 2027))
        // deletedon is written with time(), without the offset
        ->and($first['deletedon'])->toBe(1700000000)
        // empty times stay empty
        ->and($second['editedon'])->toBe(0)
        ->and($second['pub_date'])->toBe(0)
        ->and($db->table('site_snippets')->value('editedon'))->toBe($created)
        ->and($db->table('event_log')->value('createdon'))->toBe($created - 3600);

    // back to the same number restores what was stored
    ServerOffset::convertStoredTimes($db, '', '3600', 'Europe/Prague');
    expect($db->table('site_content')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all())->toBe($before['content'])
        ->and($db->table('site_snippets')->get()->map(fn ($row) => (array) $row)->all())->toBe($before['snippets'])
        ->and($db->table('event_log')->get()->map(fn ($row) => (array) $row)->all())->toBe($before['events']);
    $capsule->getConnection()->disconnect();
});

test('a change between two numbers, or none, rewrites nothing', function () {
    $capsule = serverOffsetDatabase();
    $db = $capsule->getConnection();
    $db->table('site_content')->insert(['createdon' => 1800000000, 'pub_date' => 1800000000]);

    expect(ServerOffset::convertStoredTimes($db, '3600', '7200', 'Europe/Prague'))->toBe(0)
        ->and(ServerOffset::convertStoredTimes($db, '0', '3600', 'Europe/Prague'))->toBe(0)
        ->and(ServerOffset::convertStoredTimes($db, '', null, 'Europe/Prague'))->toBe(0)
        ->and($db->table('site_content')->value('createdon'))->toBe(1800000000);

    // 0 and automatic: nothing was added, publish instants stay where they are (as the update's migration)
    expect(ServerOffset::convertStoredTimes($db, '0', '', 'Europe/Prague'))->toBe(0)
        ->and(ServerOffset::convertStoredTimes($db, '', '0', 'Europe/Prague'))->toBe(0)
        ->and($db->table('site_content')->value('pub_date'))->toBe(1800000000);
    $capsule->getConnection()->disconnect();
});

test('the update makes the seeded 0 automatic and keeps other numbers', function () {
    $capsule = serverOffsetDatabase();
    $db = $capsule->getConnection();
    $migration = require dirname(__DIR__, 3) . '/database/migrations/2026_12_06_000000_make_seeded_server_offset_automatic.php';

    $db->table('system_settings')->insert(['setting_name' => 'server_offset_time', 'setting_value' => '0']);
    $migration->up();
    expect($db->table('system_settings')->value('setting_value'))->toBe('');

    $db->table('system_settings')->update(['setting_value' => '3600']);
    $migration->up();
    expect($db->table('system_settings')->value('setting_value'))->toBe('3600');
    $capsule->getConnection()->disconnect();
});

test('new sites start automatic and the settings offer it first', function () {
    $core = dirname(__DIR__, 3);
    $factory = (string) file_get_contents($core . '/factory/settings.php');
    $controller = (string) file_get_contents($core . '/src/Controllers/SystemSettings.php');

    expect($factory)->toContain("'server_offset_time' => '',")
        ->and((string) file_get_contents($core . '/database/seeders/SystemSettingsTableSeeder.php'))
        ->toMatch("~'setting_name' => 'server_offset_time',\\s+'setting_value' => '',~")
        ->and((string) file_get_contents(dirname($core) . '/install/stubs/seeds/install/SystemSettingsTableSeeder.php'))
        ->toMatch("~'setting_name' => 'server_offset_time',\\s+'setting_value' => '',~")
        ->and($controller)->toContain("['' => ['value' => '', 'text' => __('global.serveroffset_automatic')]]")
        ->and($controller)->toContain("sprintf('UTC%+d', \$i)");
});

test('core displays show legacy timestamps from UTC or in the site timezone, never with date()', function () {
    $root = dirname(__DIR__, 4);
    $widget = (string) file_get_contents($root . '/manager/views/page/2.blade.php');
    $info = (string) file_get_contents($root . '/core/src/Controllers/SystemInfo.php');
    $handler = (string) file_get_contents($root . '/core/src/ExceptionHandler.php');
    $details = (string) file_get_contents($root . '/manager/views/page/eventlog_details.blade.php');
    $general = (string) file_get_contents($root . '/manager/views/page/system_settings/general.blade.php');
    $save = (string) file_get_contents($root . '/manager/processors/save_settings.processor.php');

    expect($widget)->toContain("evo()->formatTimestamp(\$now, 'H:i:s')")
        ->not->toContain("date('H:i:s', \$now)")
        ->not->toContain("date('H:i:s', evo()->timestamp(")
        ->and($info)->toContain("formatTimestamp(\$this->managerTheme->getCore()->timestamp(), 'H:i:s')")
        ->and($handler)->toContain("formatTimestamp(\$_SERVER['REQUEST_TIME']")
        ->and($details)->toContain('EvolutionCMS()->timestampTimezone()')
        ->and($general)->toContain("gmdate('H:i:s')")
        ->and($save)->toContain('ServerOffset::convertStoredTimes(');
});
