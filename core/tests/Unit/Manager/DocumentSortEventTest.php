<?php

use EvolutionCMS\Support\DocumentSort;
use Tests\Mocks\CacheRefreshHarness;

/*
| OnDocSort: once per sort, from the sort page (a=56) and from a drop in the tree. The writers are
| manager scripts (driven on a stand); here what they tell the listeners.
*/

beforeEach(function () {
    defined('EVO_CLASS') || define('EVO_CLASS', CacheRefreshHarness::class);
    defined('IN_MANAGER_MODE') || define('IN_MANAGER_MODE', false);
    defined('IN_INSTALL_MODE') || define('IN_INSTALL_MODE', false);
    defined('EVO_API_MODE') || define('EVO_API_MODE', true);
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
});

it('tells the folder and its documents in their new order', function () {
    DocumentSort::announce(4, ['12', 10, '11']);
    DocumentSort::announce(0, [3, 2], true);

    expect($this->events)->toBe([
        ['OnDocSort', ['parent' => 4, 'ids' => [12, 10, 11], 'reset' => false]],
        ['OnDocSort', ['parent' => 0, 'ids' => [3, 2], 'reset' => true]],
    ]);
});

it('keeps each document once and drops what is not one', function () {
    expect(DocumentSort::documentIds(['7', 'x', '', 0, -3, '7', 8, '9.5', null]))->toBe([7, 8]);
});

it('stays quiet when nothing was sorted', function () {
    DocumentSort::announce(4, []);
    DocumentSort::announce(4, ['', 'item_']);

    expect($this->events)->toBe([]);
});
