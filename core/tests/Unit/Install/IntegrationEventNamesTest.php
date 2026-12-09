<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Facade;

const INTEGRATION_EVENTS = ['OnManagerLoginFailed', 'OnCacheCleared', 'OnDocSort', 'OnManagerPageNotFound'];

afterEach(function () {
    Facade::clearResolvedInstances();
    Capsule::connection()->disconnect();
});

function bootEventNamesDatabase(bool $seeded): Capsule
{
    $capsule = new Capsule();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => 'evo_']);
    $capsule->setAsGlobal();
    $container = $capsule->getContainer();
    $container->instance('db', $capsule->getDatabaseManager());
    $container->bind('db.schema', fn () => $capsule->getConnection()->getSchemaBuilder());
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($container);

    $capsule->getConnection()->getSchemaBuilder()->create('system_eventnames', function (Blueprint $table) {
        $table->increments('id');
        $table->string('name', 50)->unique();
        $table->integer('service')->default(0);
        $table->string('groupname', 20)->default('');
    });
    if ($seeded) {
        $capsule->table('system_eventnames')->insert(['name' => 'OnDocFormSave', 'service' => 1, 'groupname' => 'Documents']);
    }

    return $capsule;
}

function integrationEventsMigration(): object
{
    return require dirname(__DIR__, 3) . '/database/migrations/2026_12_06_000000_add_integration_event_names.php';
}

test('the migration adds each event once to an installed site', function () {
    $capsule = bootEventNamesDatabase(true);
    $migration = integrationEventsMigration();

    $migration->up();
    $migration->up();

    $rows = $capsule->table('system_eventnames')->whereIn('name', INTEGRATION_EVENTS)->get()->keyBy('name');
    expect($rows->keys()->sort()->values()->all())->toBe(collect(INTEGRATION_EVENTS)->sort()->values()->all())
        ->and($capsule->table('system_eventnames')->count())->toBe(5)
        ->and((int) $rows['OnDocSort']->service)->toBe(1)
        ->and($rows['OnDocSort']->groupname)->toBe('Documents')
        ->and((int) $rows['OnCacheCleared']->service)->toBe(4);
});

test('the migration preserves an existing registration on upgrade and rollback', function () {
    $capsule = bootEventNamesDatabase(true);
    $table = $capsule->table('system_eventnames');
    $existingId = $table->insertGetId(['name' => 'OnCacheCleared', 'service' => 3, 'groupname' => 'Custom']);
    $existing = (clone $table)->find($existingId);
    $migration = integrationEventsMigration();

    $migration->up();
    expect((clone $table)->find($existingId))->toEqual($existing)
        ->and($table->count())->toBe(5);

    $migration->down();
    expect((clone $table)->find($existingId))->toEqual($existing)
        ->and($table->count())->toBe(5);
});

test('the migration leaves an empty table to the installer seeder', function () {
    $capsule = bootEventNamesDatabase(false);

    integrationEventsMigration()->up();

    expect($capsule->table('system_eventnames')->count())->toBe(0);
});

test('both seeders of a fresh install name the events', function (string $seeder) {
    $source = file_get_contents(dirname(__DIR__, 4) . '/' . $seeder);
    foreach (INTEGRATION_EVENTS as $name) {
        expect(substr_count($source, "'" . $name . "'"))->toBe(1);
    }
})->with(['core/database/seeders/SystemEventnamesTableSeeder.php', 'install/stubs/seeds/install/SystemEventnamesTableSeeder.php']);

test('the install seeder keeps its keys unique', function () {
    preg_match_all('/^\s*(\d+) =>\s*$/m', file_get_contents(dirname(__DIR__, 4) . '/install/stubs/seeds/install/SystemEventnamesTableSeeder.php'), $keys);

    expect(count($keys[1]))->toBe(count(array_unique($keys[1])));
});
