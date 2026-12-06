<?php

use EvolutionCMS\Controllers\MoveDocument;
use EvolutionCMS\Interfaces\CoreInterface;
use EvolutionCMS\Interfaces\ManagerThemeInterface;
use EvolutionCMS\Models\SiteContent;
use Illuminate\Database\Capsule\Manager as Capsule;
use Tests\Mocks\CacheRefreshHarness;

/*
| Move document (a=52): onAfterMoveDocument used to get the new parent as old_parent, read after
| the reassignment, and the old parent kept "isfolder" when its last child went to the root.
*/

class MoveDocumentProbe extends MoveDocument
{
    public function move(): void
    {
        $this->handle();
    }

    protected function checkDocumentPermission($id, string $lang): void
    {
    }
}

function moveDocumentRun(int $id, int $newParent): array
{
    $events = [];
    $core = Mockery::mock(CoreInterface::class);
    $core->shouldReceive('getConfig')->andReturn(0);
    $core->shouldReceive('clearCache');
    $core->shouldReceive('invokeEvent')->andReturnUsing(function ($name, $params = []) use (&$events) {
        $events[$name] = $params;
        return false;
    });
    $theme = Mockery::mock(ManagerThemeInterface::class);
    $theme->shouldReceive('getCore')->andReturn($core);
    $theme->shouldReceive('alertAndQuit')->andReturnUsing(function ($message) {
        throw new RuntimeException($message);
    });

    $_REQUEST = ['id' => $id, 'new_parent' => $newParent];
    @(new MoveDocumentProbe($theme))->move();

    return $events;
}

function moveDocumentFolder(int $id): int
{
    return (int) SiteContent::withTrashed()->find($id)->isfolder;
}

beforeEach(function () {
    CacheRefreshHarness::schema(CacheRefreshHarness::boot());
    foreach ([[1, 0, 1], [2, 1, 0], [3, 0, 0], [4, 0, 1], [5, 4, 0], [6, 4, 0]] as [$id, $parent, $folder]) {
        $doc = new SiteContent();
        $doc->forceFill(['id' => $id, 'parent' => $parent, 'isfolder' => $folder, 'alias' => 'd' . $id, 'pagetitle' => 'D' . $id]);
        $doc->save();
    }
    $this->request = $_REQUEST;
});

afterEach(function () {
    $_REQUEST = $this->request;
    unset($_SESSION['itemname']);
    Capsule::connection()->disconnect();
    Mockery::close();
});

it('reports the parent the document left and the one it went to', function () {
    $events = moveDocumentRun(2, 3);

    expect($events['onBeforeMoveDocument'])->toMatchArray(['id_document' => 2, 'old_parent' => 1, 'new_parent' => 3])
        ->and($events['onAfterMoveDocument'])->toBe(['id_document' => 2, 'old_parent' => 1, 'new_parent' => 3])
        ->and((int) SiteContent::find(2)->parent)->toBe(3)
        ->and(moveDocumentFolder(3))->toBe(1)
        ->and(moveDocumentFolder(1))->toBe(0);
});

it('clears the folder flag of a parent whose last child moved to the root', function () {
    $events = moveDocumentRun(2, 0);

    expect($events['onAfterMoveDocument'])->toBe(['id_document' => 2, 'old_parent' => 1, 'new_parent' => 0])
        ->and(moveDocumentFolder(1))->toBe(0);
});

it('keeps the folder flag of a parent that still has children', function () {
    moveDocumentRun(5, 3);

    expect(moveDocumentFolder(4))->toBe(1);
});

it('keeps the folder flag when the document stays under its parent', function () {
    moveDocumentRun(2, 1);

    expect(moveDocumentFolder(1))->toBe(1);
});
