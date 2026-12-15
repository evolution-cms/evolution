<?php

use EvolutionCMS\Middleware\VerifyCsrfToken;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Response;

/*
|--------------------------------------------------------------------------
| CSRF enforcement in the Manager
|--------------------------------------------------------------------------
|
| Before 3.5.8 the middleware only compared the token when the request happened to carry one,
| so a cross-site request that omitted `_token` passed straight through to the action
| dispatcher. These tests drive the real middleware with real requests and assert that it now
| fails closed, while leaving the login flow and ordinary navigation alone.
|
*/

/**
 * Minimal stand-in for the response factory, so the middleware can be exercised without
 * booting the framework. It records what the middleware asked for.
 */
final class CsrfResponseFactoryStub
{
    public function json($data, $status = 200)
    {
        return ['kind' => 'json', 'data' => $data, 'status' => $status];
    }

    public function make($content = '', $status = 200, array $headers = [])
    {
        return ['kind' => 'text', 'data' => $content, 'status' => $status, 'headers' => $headers];
    }
}

beforeEach(function () {
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication(new Container());
    Response::swap(new CsrfResponseFactoryStub());

    $_SESSION = ['mgrValidated' => 1, '_token' => str_repeat('a', 40)];
    $_GET = [];
    $_POST = [];
});

afterEach(function () {
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication(null);
    $_SESSION = [];
    $_GET = [];
    $_POST = [];
});

/**
 * Builds a request and mirrors its parameters into the superglobals the Manager dispatcher
 * reads, so the middleware resolves the action exactly as the real request would.
 */
function csrfRequest(string $method, array $params = [], array $server = []): Request
{
    $method = strtoupper($method);
    $query = $method === 'GET' ? $params : [];
    $body = $method === 'GET' ? [] : $params;

    $_GET = $query;
    $_POST = $body;

    return Request::create('/manager/index.php', $method, $params, [], [], $server);
}

/**
 * Runs the middleware and reports whether the request reached the application.
 */
function csrfPassed(Request $request): bool
{
    $reached = false;

    $result = (new VerifyCsrfToken())->handle($request, function () use (&$reached) {
        $reached = true;

        return 'next';
    });

    if ($reached) {
        expect($result)->toBe('next');
    }

    return $reached;
}

it('allows authenticated read-only package routes without a dispatcher action', function () {
    // Livewire script/probe routes have no numeric a= id. PHP 8.5+ deprecates
    // indexing the conditional-action map with null; the request is still GET.
    expect(csrfPassed(csrfRequest('GET', ['action' => 'script'])))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| The reported vulnerability
|--------------------------------------------------------------------------
*/

it('rejects a state-changing POST that carries no token at all', function () {
    // The reported attack: a cross-site form posting a=109 (save_module) with attacker PHP in
    // `post`, and deliberately no `_token` field.
    $request = csrfRequest('POST', [
        'a' => 109,
        'mode' => 'new',
        'post' => '<?php evil(); ?>',
    ]);

    expect(csrfPassed($request))->toBeFalse();
});

it('rejects a POST whose token does not match the session', function () {
    $request = csrfRequest('POST', ['a' => 109, '_token' => str_repeat('b', 40)]);

    expect(csrfPassed($request))->toBeFalse();
});

it('rejects a state-changing POST when the session holds no token', function () {
    // Failing open on a missing session token would reopen the hole for any session that had
    // not yet rendered a form.
    unset($_SESSION['_token']);

    $request = csrfRequest('POST', ['a' => 109, '_token' => str_repeat('a', 40)]);

    expect(csrfPassed($request))->toBeFalse();
});

it('accepts a POST carrying the session token', function () {
    $request = csrfRequest('POST', ['a' => 109, '_token' => str_repeat('a', 40)]);

    expect(csrfPassed($request))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| GET actions that change state
|--------------------------------------------------------------------------
*/

it('rejects destructive GET actions without a token', function (int $action) {
    $request = csrfRequest('GET', ['a' => $action, 'id' => 3]);

    expect(csrfPassed($request))->toBeFalse();
})->with([
    6,   // delete_content
    8,   // logout - destroys the manager session
    61,  // publish_content
    94,  // duplicate_content
    110, // delete_module
    112, // execute_module - runs stored PHP through eval
    116, // delete_eventlog
    303, // delete_tmplvars
]);

it('rejects page actions whose delete parameter is sent without a token', function (array $params) {
    // Roles, permissions and categories are deleted by the same actions that render their
    // edit pages, so a single query parameter decides whether the request is destructive.
    expect(csrfPassed(csrfRequest('GET', $params)))->toBeFalse();
})->with([
    'role (a=35)' => [['a' => 35, 'id' => 3, 'action' => 'delete']],
    'role (a=36)' => [['a' => 36, 'id' => 3, 'action' => 'delete']],
    'role (a=38)' => [['a' => 38, 'id' => 3, 'action' => 'delete']],
    'opcache reset (a=53)' => [['a' => 53, 'opcache_reset' => 1]],
    'module dependency add (a=113)' => [['a' => 113, 'id' => 3, 'op' => 'add', 'newids' => '5', 'rt' => 'snip']],
    'module dependency delete (a=113)' => [['a' => 113, 'id' => 3, 'op' => 'del', 'depid' => [5]]],
    'permission (a=135)' => [['a' => 135, 'id' => 3, 'action' => 'delete']],
    'permission group (a=136)' => [['a' => 136, 'id' => 3, 'action' => 'delete']],
    'category (a=120)' => [['a' => 120, 'module_categories_manager' => ['delete' => 3, 'category' => 'x']]],
    'category (a=121)' => [['a' => 121, 'module_categories_manager' => ['delete' => 3]]],
]);

it('accepts page action deletes carrying the session token', function (array $params) {
    $params['_token'] = str_repeat('a', 40);

    expect(csrfPassed(csrfRequest('GET', $params)))->toBeTrue();
})->with([
    'role' => [['a' => 35, 'id' => 3, 'action' => 'delete']],
    'opcache reset' => [['a' => 53, 'opcache_reset' => 1]],
    'permission' => [['a' => 135, 'id' => 3, 'action' => 'delete']],
    'category' => [['a' => 120, 'module_categories_manager' => ['delete' => 3]]],
]);

it('keeps the role, permission and category pages reachable without a token', function (array $params) {
    expect(csrfPassed(csrfRequest('GET', $params)))->toBeTrue();
})->with([
    'edit role' => [['a' => 35, 'id' => 3]],
    'new role' => [['a' => 38]],
    'system info' => [['a' => 53]],
    'module dependencies' => [['a' => 113, 'id' => 3]],
    'edit permission' => [['a' => 135, 'id' => 3]],
    'edit permission group' => [['a' => 136, 'id' => 3]],
    'category manager' => [['a' => 120]],
]);

it('does not treat the delete parameter as destructive on unrelated pages', function () {
    // Only the role, permission and category actions act on ?action=delete.
    expect(csrfPassed(csrfRequest('GET', ['a' => 27, 'id' => 3, 'action' => 'delete'])))->toBeTrue();
});

it('does not reach an element delete processor without the current session token', function (int $action) {
    expect(csrfPassed(csrfRequest('GET', ['a' => $action, 'id' => 3])))->toBeFalse()
        ->and(csrfPassed(csrfRequest('GET', ['a' => $action, 'id' => 3, '_token' => 'stale'])))->toBeFalse()
        ->and(csrfPassed(csrfRequest('GET', ['a' => $action, 'id' => 3, '_token' => str_repeat('a', 40)])))->toBeTrue();
})->with([21, 80, 25, 104, 303, 110]);

it('accepts destructive GET actions carrying the session token', function () {
    $request = csrfRequest('GET', ['a' => 112, 'id' => 3, '_token' => str_repeat('a', 40)]);

    expect(csrfPassed($request))->toBeTrue();
});

it('leaves ordinary GET navigation alone', function (int $action) {
    // Editing forms and list pages are reached constantly by the manager UI and must not need
    // a token, otherwise every bookmark and back button in the panel breaks.
    $request = csrfRequest('GET', ['a' => $action, 'id' => 3]);

    expect(csrfPassed($request))->toBeTrue();
})->with([
    2,   // welcome
    3,   // resource view
    27,  // edit resource
    76,  // element list
    107, // edit module
]);

/*
|--------------------------------------------------------------------------
| The login flow
|--------------------------------------------------------------------------
*/

it('does not require a token before the manager session is validated', function () {
    // The login form is rendered without a manager session, so enforcing here would lock
    // everyone out while closing no cross-site vector.
    unset($_SESSION['mgrValidated']);

    $request = csrfRequest('POST', ['a' => 0, 'username' => 'admin', 'password' => 'secret']);

    expect(csrfPassed($request))->toBeTrue();
});

it('does not require a token when there is no session at all', function () {
    $_SESSION = [];

    $request = csrfRequest('POST', ['a' => 0]);

    expect(csrfPassed($request))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Token transport and response shape
|--------------------------------------------------------------------------
*/

it('accepts the token from the X-CSRF-TOKEN header', function () {
    $request = csrfRequest('POST', ['a' => 109], ['HTTP_X_CSRF_TOKEN' => str_repeat('a', 40)]);

    expect(csrfPassed($request))->toBeTrue();
});

it('answers XHR callers with JSON and page requests with a page', function (string $accept) {
    $xhr = csrfRequest('POST', ['a' => 109], [
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        'HTTP_ACCEPT' => $accept,
    ]);
    $page = csrfRequest('GET', ['a' => 6, 'id' => 3]);

    $middleware = new VerifyCsrfToken();
    $noop = fn () => 'next';

    expect($middleware->handle($xhr, $noop))
        ->toMatchArray(['kind' => 'json', 'status' => 403])
        ->and($middleware->handle($page, $noop))
        ->toMatchArray(['kind' => 'text', 'status' => 403]);
})->with(['text/html', '*/*', 'application/json']);

it('explains the rejection with the localized lexicon text', function () {
    $middleware = new VerifyCsrfToken();
    $noop = fn () => 'next';

    $json = $middleware->handle(csrfRequest('POST', ['a' => 109], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']), $noop);
    // a form that posts in the background (ajax=1) shows the answer itself
    $text = $middleware->handle(csrfRequest('POST', ['a' => 109, 'ajax' => '1']), $noop);

    expect($json['data'])->toBe(\EvolutionCMS\Support\CsrfMessage::payload())
        ->and($json['data']['code'])->toBe('csrf_token_mismatch')
        ->and($text['data'])->toBe(\EvolutionCMS\Support\CsrfMessage::text())
        ->and($text['data'])->not->toContain('<')
        ->and($text['headers']['Content-Type'])->toBe('text/plain; charset=UTF-8');
});

it('sends a refused page on to the start page instead of a page a reload cannot leave', function (string $method, array $params) {
    // a reload sends the spent token in the address or the form again: the old answer was final
    $page = (new VerifyCsrfToken())->handle(csrfRequest($method, $params), fn () => 'next');

    expect($page)->toMatchArray(['kind' => 'text', 'status' => 403])
        ->and($page['headers']['Content-Type'])->toBe('text/html; charset=UTF-8')
        ->and($page['headers']['Cache-Control'])->toBe('no-store')
        ->and($page['data'])->toBe(\EvolutionCMS\Support\CsrfMessage::page(VerifyCsrfToken::managerPath(defined('EVO_MANAGER_URL') ? EVO_MANAGER_URL : null)));
})->with([
    'the logout link of a page left open' => ['GET', ['a' => 8, '_token' => str_repeat('b', 40)]],
    'a stale link' => ['GET', ['a' => 2, '_token' => str_repeat('b', 40)]],
    'a form of a page left open' => ['POST', ['a' => 5, '_token' => str_repeat('b', 40)]],
]);

it('answers the login form of a browser that signed in meanwhile with the manager, without reading it', function () {
    $url = VerifyCsrfToken::managerPath(defined('EVO_MANAGER_URL') ? EVO_MANAGER_URL : null);
    $form = ['username' => 'someone', 'password' => 'secret'];
    $middleware = new VerifyCsrfToken();
    $reached = fn () => throw new RuntimeException('the login ran');

    $background = Request::create('/manager/index.php?a=0', 'POST', $form + ['ajax' => '1']);
    $plain = Request::create('/manager/index.php?a=0', 'POST', $form);

    expect($middleware->handle($background, $reached))->toBe([
        'kind' => 'text', 'data' => 'Location: ' . $url, 'status' => 200,
        'headers' => ['Cache-Control' => 'no-store', 'Content-Type' => 'text/plain; charset=UTF-8'],
    ])->and($middleware->handle($plain, $reached))->toBe([
        'kind' => 'text', 'data' => '', 'status' => 303,
        'headers' => ['Cache-Control' => 'no-store', 'Location' => $url],
    ]);
});

it('treats only a POST to the login action as the login form', function (string $method, string $uri) {
    $request = Request::create($uri, $method, ['ajax' => '1']);

    expect((new VerifyCsrfToken())->handle($request, fn () => 'next'))
        ->toMatchArray(['data' => \EvolutionCMS\Support\CsrfMessage::text(), 'status' => 403]);
})->with([
    'another action' => ['POST', '/manager/index.php?a=5'],
    'the action in the body only' => ['POST', '/manager/index.php?b=0'],
]);

it('keeps the login exception to the action dispatcher', function () {
    // a route of the group that ignores `a` must not answer a refused POST as a sign-in
    $request = Request::create('/manager/modules/3?a=0', 'POST', ['ajax' => '1']);
    $request->setRouteResolver(fn () => new \Illuminate\Routing\Route('POST', 'modules/{id}', fn () => null));

    expect((new VerifyCsrfToken())->handle($request, fn () => 'next'))
        ->toMatchArray(['data' => \EvolutionCMS\Support\CsrfMessage::text(), 'status' => 403]);
});

it('sends recovery to the manager path on this origin, never to a scheme the server guessed', function (?string $url, string $path) {
    expect(VerifyCsrfToken::managerPath($url))->toBe($path);
})->with([
    'behind a TLS proxy' => ['http://example.com/sub/manager/', '/sub/manager/'],
    'a renamed manager' => ['https://example.com/admin7/', '/admin7/'],
    'no manager url' => [null, 'index.php'],
    'no path' => ['https://example.com', 'index.php'],
    'a doubled slash' => ['https://example.com//evil.test/manager/', '/evil.test/manager/'],
]);

it('keeps checking the login form of a session that is not signed in', function () {
    $_SESSION = ['_token' => str_repeat('a', 40)];

    expect(csrfPassed(Request::create('/manager/index.php?a=0', 'POST', ['username' => 'x', 'password' => 'y', 'ajax' => '1'])))
        ->toBeTrue();
});

it('answers non-XHR JSON clients with a JSON rejection', function () {
    $request = csrfRequest('POST', ['a' => 109], ['HTTP_ACCEPT' => 'application/json']);

    expect((new VerifyCsrfToken())->handle($request, fn () => 'next'))
        ->toMatchArray(['kind' => 'json', 'status' => 403]);
});

it('lets HEAD and OPTIONS through for ordinary navigation', function (string $method) {
    unset($_SESSION['_token']);

    $request = csrfRequest($method, ['a' => 2]);

    expect(csrfPassed($request))->toBeTrue();
})->with(['HEAD', 'OPTIONS']);

it('rejects destructive actions even through HEAD and OPTIONS', function (string $method) {
    expect(csrfPassed(csrfRequest($method, ['a' => 6, 'id' => 3])))->toBeFalse();
})->with(['HEAD', 'OPTIONS']);

it('does not exempt a POST disguised with a safe method override', function () {
    $request = csrfRequest('POST', ['a' => 2], ['HTTP_X_HTTP_METHOD_OVERRIDE' => 'GET']);
    expect(csrfPassed($request))->toBeFalse();
});

it('rejects an explicitly stale token even on ordinary navigation', function () {
    expect(csrfPassed(csrfRequest('GET', ['a' => 2, '_token' => 'old'])))->toBeFalse();
});

it('compares tokens in constant time', function () {
    // A plain string comparison leaks the token a byte at a time under timing analysis.
    $source = file_get_contents(__DIR__ . '/../../../src/Middleware/VerifyCsrfToken.php');

    expect($source)->toContain('hash_equals(');
});
