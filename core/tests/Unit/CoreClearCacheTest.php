<?php

use EvolutionCMS\Core;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;

/*
| Core::clearCache() for a document id and for page caches ('').
|
| Page cache files live in bootstrapPath(), which has no trailing separator. Both branches
| used to glob "<storage>/bootstrapdocid_*" and "<storage>/bootstrap*" and deleted nothing:
| a scheduled unpublish and a database restore left the old pages in place. Clearing one page
| also wiped every compiled Blade view, so the next requests recompiled the whole site.
*/

class ClearCacheCore extends Core
{
    public array $settings = [];

    public function __construct()
    {
        // clearCache() needs paths, config and files only
    }

    public function getConfig($name = '', $default = null)
    {
        return $this->settings[$name] ?? $default;
    }

    public array $events = [];
    /** @var callable|null a listener of OnCacheCleared */
    public $listener = null;

    public function invokeEvent($evtName, $extParams = [])
    {
        $this->events[] = [$evtName, $extParams];
        if ($this->listener !== null) {
            ($this->listener)($this);
        }

        return false;
    }
}

function clearCacheFiles(string $dir): array
{
    $names = array_map('basename', glob($dir . '/*') ?: []);
    sort($names);

    return $names;
}

beforeEach(function () {
    $this->root = str_replace('\\', '/', sys_get_temp_dir()) . '/evo-clear-cache-' . uniqid();
    $this->pages = $this->root . '/bootstrap';
    $this->views = $this->root . '/views';
    mkdir($this->pages, 0777, true);
    mkdir($this->views, 0777, true);

    $this->core = new ClearCacheCore();
    $this->core->useStoragePath($this->root);
    $this->core->instance('config', new Repository(['view' => ['compiled' => $this->views]]));
    $this->core->instance('files', new Filesystem());

    foreach (['docid_5.pageCache.php', 'docid_5_abc.pageCache.php', 'docid_5_def.pageCache.php',
        'docid_50.pageCache.php', 'docid_50_abc.pageCache.php', 'docid_6.pageCache.php',
        'siteCache.idx.php', 'sitePublishing.idx.php'] as $name) {
        file_put_contents($this->pages . '/' . $name, '<?php die(); ?>');
    }
    file_put_contents($this->views . '/compiled-a.php', '<?php');
    file_put_contents($this->views . '/compiled-b.php', '<?php');
    $this->savedGet = $_GET;
});

afterEach(function () {
    $_GET = $this->savedGet;
    (new Filesystem())->deleteDirectory($this->root);
});

it('builds the page cache path inside the bootstrap folder', function () {
    expect($this->core->bootstrapPath())->toBe($this->root . DIRECTORY_SEPARATOR . 'bootstrap');
});

it('drops every cached variant of one page and nothing else', function (int $cacheType) {
    $this->core->settings['cache_type'] = $cacheType;
    $_GET = ['page' => '2'];

    $this->core->clearCache('5');

    expect(clearCacheFiles($this->pages))->toBe([
        'docid_50.pageCache.php', 'docid_50_abc.pageCache.php', 'docid_6.pageCache.php',
        'siteCache.idx.php', 'sitePublishing.idx.php',
    ]);
})->with([1, 2]);

it('keeps compiled views when one page is cleared', function () {
    $this->core->clearCache('5');
    $this->core->clearCache([6, '50']);

    expect(clearCacheFiles($this->views))->toBe(['compiled-a.php', 'compiled-b.php'])
        ->and(clearCacheFiles($this->pages))->toBe(['siteCache.idx.php', 'sitePublishing.idx.php']);
});

it('drops the current page under a key that does not carry its id', function () {
    file_put_contents($this->pages . '/docid_custom-key.pageCache.php', '<?php die(); ?>');
    $this->core->documentIdentifier = 7;
    $this->core->cacheKey = 'custom-key';

    $this->core->clearCache('7');

    expect(is_file($this->pages . '/docid_custom-key.pageCache.php'))->toBeFalse();
});

it('drops all page caches but keeps the site cache files', function () {
    $this->core->clearCache();

    expect(clearCacheFiles($this->pages))->toBe(['siteCache.idx.php', 'sitePublishing.idx.php'])
        ->and(clearCacheFiles($this->views))->toBe([]);
});


it('reports a clear once, with the documents whose pages went', function () {
    $this->core->clearCache(['5', 6, 5]);
    $this->core->clearCache('5');

    expect($this->core->events)->toBe([
        ['OnCacheCleared', ['types' => [5, 6, 5], 'all_pages' => false, 'ids' => [5, 6]]],
        ['OnCacheCleared', ['types' => [5], 'all_pages' => false, 'ids' => [5]]],
    ]);
});

it('reports every page gone for a clear that is not of one document', function (string|array $type, array $types) {
    $this->core->clearCache($type);

    expect($this->core->events)->toBe([['OnCacheCleared', ['types' => $types, 'all_pages' => true, 'ids' => []]]]);
})->with([
    'page caches' => ['', ['']],
    'mixed' => [['5', 5, ''], [5, 5, '']],
]);

it('does not report again what a listener clears', function () {
    $this->core->listener = function (ClearCacheCore $core) {
        $core->listener = null;
        $core->clearCache('6');
    };

    $this->core->clearCache('5');

    expect($this->core->events)->toHaveCount(1)
        ->and(clearCacheFiles($this->pages))->not->toContain('docid_6.pageCache.php');

    $this->core->clearCache('50');
    expect($this->core->events)->toHaveCount(2);
});
