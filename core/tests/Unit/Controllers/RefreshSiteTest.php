<?php

use EvolutionCMS\Controllers\RefreshSite;
use EvolutionCMS\Interfaces\CoreInterface;
use EvolutionCMS\Interfaces\ManagerThemeInterface;
use EvolutionCMS\Models\SiteContent;
use Illuminate\Database\Capsule\Manager as Capsule;
use Tests\Mocks\CacheRefreshHarness;

/*
| Refresh site (a=26) (un)published due documents without OnDocPublished / OnDocUnPublished and
| without publishedon, which the scheduled transition (Core::runPubStatusSync()) does fire and set.
*/

const REFRESH_SITE_NOW = 1_800_000_000;

function refreshSiteRun(bool $mayPublish = true): array
{
    $calls = [];
    $core = Mockery::mock(CoreInterface::class);
    $core->shouldReceive('getDatabase')->andReturn(Mockery::mock(\EvolutionCMS\Database::class));
    $core->shouldReceive('timestamp')->andReturn(REFRESH_SITE_NOW);
    $core->shouldReceive('hasPermission')->andReturnUsing(fn ($name) => $name === 'publish_document' && !$mayPublish ? 0 : 1);
    $core->shouldReceive('clearCache')->andReturnUsing(function ($type) use (&$calls) {
        $calls[] = ['clearCache', $type];
    });
    $core->shouldReceive('invokeEvent')->andReturnUsing(function ($name, $params = []) use (&$calls) {
        $calls[] = [$name, $params];
        return false;
    });
    $theme = Mockery::mock(ManagerThemeInterface::class);
    $theme->shouldReceive('getCore')->andReturn($core);

    (new RefreshSite($theme))->process();

    return $calls;
}

function refreshSiteDoc(int $id): array
{
    $doc = SiteContent::withTrashed()->find($id);

    return [(int) $doc->published, (int) $doc->publishedon];
}

beforeEach(function () {
    $capsule = CacheRefreshHarness::boot();
    CacheRefreshHarness::schema($capsule);
    $capsule->getConnection()->getSchemaBuilder()->table('site_content', function ($t) {
        $t->unsignedInteger('publishedon')->default(0);
    });
    $past = REFRESH_SITE_NOW - 60;
    $future = REFRESH_SITE_NOW + 3600;
    // id => published, pub_date, unpub_date, publishedon
    foreach ([
        1 => [0, $past, 0, 0],          // due to publish
        2 => [1, 0, $past, 1000],       // due to unpublish
        3 => [0, $future, 0, 0],        // not yet
        4 => [1, 0, 0, 1000],           // nothing scheduled
    ] as $id => [$published, $pub, $unpub, $on]) {
        $doc = new SiteContent();
        $doc->forceFill(['id' => $id, 'alias' => 'd' . $id, 'pagetitle' => 'D' . $id, 'published' => $published,
            'pub_date' => $pub, 'unpub_date' => $unpub, 'publishedon' => $on]);
        $doc->save();
    }
});

afterEach(function () {
    Capsule::connection()->disconnect();
    Mockery::close();
});

it('fires the publish events for the documents it changes, after the cache is cleared', function () {
    expect(refreshSiteRun())->toBe([
        ['clearCache', 'full'],
        ['OnDocPublished', ['docid' => 1]],
        ['OnDocUnPublished', ['docid' => 2]],
        ['OnSiteRefresh', []],
    ]);
});

it('sets publishedon like the scheduled transition', function () {
    refreshSiteRun();

    expect(refreshSiteDoc(1))->toBe([1, REFRESH_SITE_NOW])
        ->and(refreshSiteDoc(2))->toBe([0, 0])
        ->and(refreshSiteDoc(3))->toBe([0, 0])
        ->and(refreshSiteDoc(4))->toBe([1, 1000]);
});

it('changes nothing and fires no publish event without publish_document', function () {
    expect(refreshSiteRun(false))->toBe([['clearCache', 'full'], ['OnSiteRefresh', []]])
        ->and(refreshSiteDoc(1))->toBe([0, 0])
        ->and(refreshSiteDoc(2))->toBe([1, 1000]);
});
