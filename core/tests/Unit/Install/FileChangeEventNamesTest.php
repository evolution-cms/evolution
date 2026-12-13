<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Facade;

const FILE_CHANGE_EVENTS = [
    'OnBeforeFileBrowserSave', 'OnFileBrowserSave', 'OnBeforeFileBrowserNewFile', 'OnFileBrowserNewFile',
    'OnBeforeFileBrowserNewFolder', 'OnFileBrowserNewFolder', 'OnBeforeFileBrowserUnzip', 'OnFileBrowserUnzip',
];

afterEach(function () {
    Facade::clearResolvedInstances();
    Capsule::connection()->disconnect();
});

function bootFileChangeEventNames(bool $seeded): Capsule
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
        $capsule->table('system_eventnames')->insert(['name' => 'OnFileBrowserUpload', 'service' => 1, 'groupname' => 'File Browser Events']);
    }

    return $capsule;
}

function fileChangeEventsMigration(): object
{
    return require dirname(__DIR__, 3) . '/database/migrations/2026_12_13_000000_add_file_change_event_names.php';
}

test('the migration adds each file change event once, among the file browser events', function () {
    $capsule = bootFileChangeEventNames(true);
    $migration = fileChangeEventsMigration();

    $migration->up();
    $migration->up();

    $rows = $capsule->table('system_eventnames')->whereIn('name', FILE_CHANGE_EVENTS)->get();
    expect($rows->pluck('name')->sort()->values()->all())->toBe(collect(FILE_CHANGE_EVENTS)->sort()->values()->all())
        ->and($capsule->table('system_eventnames')->count())->toBe(9)
        ->and($rows->pluck('groupname')->unique()->all())->toBe(['File Browser Events'])
        ->and($rows->pluck('service')->map(fn ($s) => (int) $s)->unique()->all())->toBe([1]);
});

test('the migration keeps an existing registration and leaves an empty table to the seeder', function () {
    $capsule = bootFileChangeEventNames(true);
    $id = $capsule->table('system_eventnames')->insertGetId(['name' => 'OnFileBrowserSave', 'service' => 3, 'groupname' => 'Custom']);
    $before = $capsule->table('system_eventnames')->find($id);

    fileChangeEventsMigration()->up();
    expect($capsule->table('system_eventnames')->find($id))->toEqual($before)
        ->and($capsule->table('system_eventnames')->count())->toBe(9);

    $empty = bootFileChangeEventNames(false);
    fileChangeEventsMigration()->up();
    expect($empty->table('system_eventnames')->count())->toBe(0);
});

test('both seeders of a fresh install name the file change events once', function (string $seeder) {
    $source = file_get_contents(dirname(__DIR__, 4) . '/' . $seeder);
    foreach (FILE_CHANGE_EVENTS as $name) {
        expect(substr_count($source, "'" . $name . "'"))->toBe(1);
    }
})->with(['core/database/seeders/SystemEventnamesTableSeeder.php', 'install/stubs/seeds/install/SystemEventnamesTableSeeder.php']);
