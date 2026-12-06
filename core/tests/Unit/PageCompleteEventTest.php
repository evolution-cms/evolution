<?php

use EvolutionCMS\Core;

/*
| OnWebPageComplete fires for every document, including one rendered from a template file
| (Blade and other view engines). prepareResponse() used to register postProcess() only for
| database templates, so page counters and stats plugins never saw template-file pages.
*/

class PageCompleteCore extends Core
{
    public array $settings = ['enable_cache' => 1];
    public array $fired = [];

    public function __construct()
    {
    }

    public function getConfig($name = '', $default = null)
    {
        return $this->settings[$name] ?? $default;
    }

    public function invokeEvent($evtName, $extParams = [])
    {
        $this->fired[] = $evtName;

        return false;
    }

    public function getHashFile($key)
    {
        throw new LogicException('a template-file page must not be written to the page cache');
    }
}

it('registers postProcess for every document, template file or not', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Core.php');
    preg_match('/public function prepareResponse\(\).*?\n    }\n/s', $source, $method);

    expect($method[0] ?? '')->toContain("'postProcess'")
        ->not->toMatch('/if\s*\(\s*!\s*\$template\s*\)\s*\{\s*(register_shutdown_function|evo_register_shutdown)\(/');
});

it('fires OnWebPageComplete for a template-file page without caching it', function () {
    $core = new PageCompleteCore();
    $core->documentGenerated = 1;
    $core->cacheKey = '5';
    // what prepareResponse() leaves for a document rendered from a template file
    $core->documentObject = ['id' => 5, 'type' => 'document', 'published' => 1, 'cacheable' => 0];

    $core->postProcess();

    expect($core->fired)->toBe(['OnWebPageComplete']);
});
