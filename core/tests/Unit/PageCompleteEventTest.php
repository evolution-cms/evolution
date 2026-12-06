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

    public array $params = [];

    public function invokeEvent($evtName, $extParams = [])
    {
        $this->fired[] = $evtName;
        $this->params[] = $extParams;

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

it('tells the document, the status and whether the page came from the cache', function (int $generated, bool $fromCache) {
    $core = new PageCompleteCore();
    $core->documentIdentifier = 5;
    $core->documentGenerated = $generated;
    $core->documentObject = ['id' => 5, 'type' => 'document', 'published' => 1, 'cacheable' => 0];

    $core->postProcess();

    // the CLI has no response code; a web request reports its own
    expect($core->params)->toBe([['docid' => 5, 'http_status' => 200, 'from_cache' => $fromCache]]);
})->with([
    'generated' => [1, false],
    'from the page cache' => [0, true],
]);

it('tells OnPageNotFound the request', function () {
    $server = $_SERVER;
    $_SERVER['REQUEST_URI'] = '/old-path?utm=x';
    $_SERVER['REQUEST_METHOD'] = 'HEAD';
    $core = new class extends PageCompleteCore {
        public function setSystemCacheKey(string $systemCacheKey): void
        {
        }

        public function sendForward($id, $responseCode = '')
        {
            throw new RuntimeException('forwarded');
        }
    };

    try {
        $core->sendErrorPage();
    } catch (Throwable) {
        // what follows the event (the forward to the error page) needs a running site
    } finally {
        $_SERVER = $server;
    }

    expect($core->fired[0])->toBe('OnPageNotFound')
        ->and($core->params[0])->toBe(['request_uri' => '/old-path?utm=x', 'request_method' => 'HEAD']);
});
