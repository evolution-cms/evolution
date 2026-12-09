<?php

use EvolutionCMS\Core;
use EvolutionCMS\Facades\UrlProcessor;

class PageEventPayloadCore extends Core
{
    public array $events = [];
    public array $forward = [];

    public function __construct()
    {
    }

    public function getConfig($name = '', $default = null)
    {
        return $name === 'enable_cache' ? 1 : $default;
    }

    public function invokeEvent($evtName, $extParams = [])
    {
        $this->events[] = [$evtName, $extParams];

        return false;
    }

    public function setSystemCacheKey(string $systemCacheKey): void
    {
    }

    public function sendForward($id, $responseCode = '')
    {
        $this->forward = [$id, $responseCode];
    }
}

it('tells OnWebPageComplete the document, status and cache origin', function (int $generated, bool $fromCache) {
    $core = new PageEventPayloadCore();
    $core->documentIdentifier = 5;
    $core->documentGenerated = $generated;
    $core->documentObject = ['id' => 5, 'type' => 'document', 'published' => 1, 'cacheable' => 0];

    $core->postProcess();

    expect($core->events)->toBe([
        ['OnWebPageComplete', ['docid' => 5, 'http_status' => http_response_code() ?: 200, 'from_cache' => $fromCache]],
    ]);
})->with([
    'generated' => [1, false],
    'from the page cache' => [0, true],
]);

it('tells OnPageNotFound only the request path and method', function ($uri, string $path) {
    if (!class_exists('UrlProcessor')) {
        class_alias(UrlProcessor::class, 'UrlProcessor');
    }

    $server = $_SERVER;
    $originalProcessor = UrlProcessor::getFacadeRoot();
    $core = new PageEventPayloadCore();

    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['REQUEST_METHOD'] = 'HEAD';
    UrlProcessor::swap(new EvolutionCMS\UrlProcessor($core));

    try {
        $core->sendErrorPage();
    } finally {
        $_SERVER = $server;
        if ($originalProcessor !== null) {
            UrlProcessor::swap($originalProcessor);
        } else {
            UrlProcessor::clearResolvedInstance('UrlProcessor');
        }
    }

    expect($core->events)->toBe([['OnPageNotFound', ['request_uri' => $path, 'request_method' => 'HEAD']]])
        ->and($core->forward)->toBe([1, 'HTTP/1.0 404 Not Found']);
})->with([
    'query string and encoded question mark' => ['/old%3Fpath?token=demo-only', '/old%3Fpath'],
    'path without query' => ['/old-path', '/old-path'],
    'repeated leading slashes' => ['//old/path?token=demo-only', '//old/path'],
    'absolute request URI' => ['https://example.test/old-path?token=demo-only#fragment', '/old-path'],
    'non-string request URI' => [null, ''],
]);
