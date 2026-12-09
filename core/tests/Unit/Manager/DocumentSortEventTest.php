<?php

use EvolutionCMS\Support\DocumentSort;
use Illuminate\Database\Capsule\Manager as Capsule;
use Tests\Mocks\CacheRefreshHarness;

beforeEach(function () {
    CacheRefreshHarness::schema(CacheRefreshHarness::boot());
    Capsule::table('site_content')->insert([
        ['id' => 10, 'parent' => 4, 'menuindex' => 0],
        ['id' => 11, 'parent' => 4, 'menuindex' => 1],
        ['id' => 12, 'parent' => 4, 'menuindex' => 2],
        ['id' => 13, 'parent' => 9, 'menuindex' => 9],
    ]);

    global $evo;
    $this->evo = $evo;
    $this->events = [];
    $events = &$this->events;
    $evo = new class($events) {
        public function __construct(private array &$events)
        {
        }

        public function invokeEvent($name, $params = [])
        {
            $this->events[] = [$name, $params];

            return false;
        }
    };
});

afterEach(function () {
    global $evo;
    $evo = $this->evo;
    Capsule::connection()->disconnect();
});

it('announces the saved reorder once and skips documents outside the folder', function () {
    $sorted = DocumentSort::save(4, ['12', 13, 99, 11, '10', '12']);
    DocumentSort::announce(4, $sorted);

    expect($this->events)->toBe([
        ['OnDocSort', ['parent' => 4, 'ids' => [12, 11, 10], 'reset' => false]],
    ])->and(Capsule::table('site_content')->orderBy('id')->pluck('menuindex', 'id')->all())
        ->toBe([10 => 4, 11 => 3, 12 => 0, 13 => 9]);
});

it('announces reset in persisted order including documents already at zero', function () {
    $sorted = DocumentSort::save(4, [12, 13, 11, 10], true);
    DocumentSort::announce(4, $sorted, true);

    expect($this->events)->toBe([
        ['OnDocSort', ['parent' => 4, 'ids' => [10, 11, 12], 'reset' => true]],
    ])->and(Capsule::table('site_content')->orderBy('id')->pluck('menuindex', 'id')->all())
        ->toBe([10 => 0, 11 => 0, 12 => 0, 13 => 9]);
});

it('keeps each document once and drops what is not one', function () {
    expect(DocumentSort::documentIds(['7', 'x', '', 0, -3, '7', 8, '9.5', null]))->toBe([7, 8]);
});

it('stays quiet when nothing was sorted', function () {
    DocumentSort::announce(4, DocumentSort::save(4, []));
    DocumentSort::announce(4, DocumentSort::save(4, ['', 'item_', 13, 99]));

    expect($this->events)->toBe([]);
});
