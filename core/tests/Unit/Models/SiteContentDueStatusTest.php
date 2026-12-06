<?php

use EvolutionCMS\Models\SiteContent;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Events\QueryExecuted;
use Tests\Mocks\CacheRefreshHarness;

/*
| SiteContent::applyDueStatus(), shared by Refresh site and the front end's scheduled sync: each
| document is written by an update that repeats the due conditions, and only the documents this
| call changed are reported, so a transition is announced exactly once.
*/

const DUE_STATUS_NOW = 1_800_000_000;

beforeEach(function () {
    $capsule = CacheRefreshHarness::boot();
    CacheRefreshHarness::schema($capsule);
    $capsule->getConnection()->getSchemaBuilder()->table('site_content', function ($t) {
        $t->unsignedInteger('publishedon')->default(0);
    });
    $past = DUE_STATUS_NOW - 60;
    // id => published, pub_date, unpub_date
    foreach ([1 => [0, $past, 0], 2 => [0, $past, 0], 3 => [1, 0, $past], 4 => [1, 0, $past]] as $id => [$published, $pub, $unpub]) {
        $doc = new SiteContent();
        $doc->forceFill(['id' => $id, 'alias' => 'd' . $id, 'pagetitle' => 'D' . $id, 'published' => $published,
            'pub_date' => $pub, 'unpub_date' => $unpub, 'publishedon' => $published ? 1000 : 0]);
        $doc->save();
    }
});

afterEach(function () {
    Capsule::connection()->disconnect();
});

/** Runs $change once, right after the first query that selects the due ids of $scope. */
function dueStatusBetweenSelectAndWrite(string $scope, callable $change): void
{
    $done = false;
    Capsule::connection()->listen(function (QueryExecuted $query) use (&$done, $scope, $change) {
        $isSelect = stripos($query->sql, 'select') === 0;
        $matches = $scope === 'publish' ? str_contains($query->sql, '"published" = ?') && in_array(0, $query->bindings, true)
            : str_contains($query->sql, '"unpub_date" <= ?');
        if (!$done && $isSelect && $matches) {
            $done = true;
            $change();
        }
    });
}

it('reports the documents it changed and nothing on a second run', function () {
    expect(SiteContent::applyDueStatus(DUE_STATUS_NOW))->toBe(['published' => [1, 2], 'unpublished' => [3, 4]])
        ->and(SiteContent::applyDueStatus(DUE_STATUS_NOW))->toBe(['published' => [], 'unpublished' => []])
        ->and(SiteContent::find(1)->publishedon)->toEqual(DUE_STATUS_NOW)
        ->and(SiteContent::withTrashed()->find(3)->publishedon)->toEqual(0);
});

it('leaves a document another run changed first to that run', function () {
    // the front end's sync (or a second Refresh site) publishes 1 and unpublishes 3 meanwhile
    dueStatusBetweenSelectAndWrite('publish', fn () => Capsule::table('site_content')->where('id', 1)->update(['published' => 1, 'publishedon' => 42]));
    dueStatusBetweenSelectAndWrite('unpublish', fn () => Capsule::table('site_content')->where('id', 3)->update(['published' => 0, 'publishedon' => 0]));

    expect(SiteContent::applyDueStatus(DUE_STATUS_NOW))->toBe(['published' => [2], 'unpublished' => [4]])
        // its write stays: publishedon is the other run's
        ->and((int) SiteContent::find(1)->publishedon)->toBe(42);
});

it('does not apply a schedule changed after the documents were selected', function () {
    dueStatusBetweenSelectAndWrite('publish', fn () => Capsule::table('site_content')->where('id', 2)->update(['pub_date' => DUE_STATUS_NOW + 3600]));
    dueStatusBetweenSelectAndWrite('unpublish', fn () => Capsule::table('site_content')->where('id', 4)->update(['unpub_date' => 0]));

    expect(SiteContent::applyDueStatus(DUE_STATUS_NOW))->toBe(['published' => [1], 'unpublished' => [3]])
        ->and((int) SiteContent::withTrashed()->find(2)->published)->toBe(0)
        ->and((int) SiteContent::withTrashed()->find(4)->published)->toBe(1);
});
