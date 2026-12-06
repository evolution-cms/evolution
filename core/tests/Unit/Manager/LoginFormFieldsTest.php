<?php

use EvolutionCMS\Services\AuthServices;

/*
| The login form posts every named field (a widget that OnManagerLoginFormRender adds, such as a
| challenge token, was dropped by the hand-built body), and an unticked "Remember me" posts 0:
| the body carried "rememberme=1" whatever the box said. The fallback template posted to
| processors/login.processor.php, which no longer exists.
|
| The remembered login name is read from the cookie the user-manager package writes
| (modx_remember_manager) as well as from evo_remember_manager, which was all the core read.
*/

function loginTemplate(string $theme): string
{
    return (string) file_get_contents(dirname(__DIR__, 4) . "/manager/media/style/$theme/login.tpl");
}

it('posts every named field of the login form', function (string $theme) {
    $template = loginTemplate($theme);

    expect($template)->toContain('new URLSearchParams(new FormData(form))')
        ->toContain("body.set('ajax', '1');")
        ->toContain("if (form.rememberme && !form.rememberme.checked) {")
        ->toContain("body.set('rememberme', '0');")
        ->toContain('xhr.send(body.toString());')
        ->not->toContain("xhr.send('ajax=1&username='")
        ->not->toContain('form.rememberme.value');
})->with(['default', 'common']);

it('posts the fallback login form to the manager login action', function () {
    $template = loginTemplate('common');

    expect($template)->not->toContain('login.processor.php')
        ->toContain('action="?a=0"')
        ->toContain("xhr.open('POST', '?a=0', true);");
});

it('reads the remembered login name from either cookie name', function (array $cookies, ?string $expected) {
    $saved = $_COOKIE;
    $_COOKIE = $cookies;
    try {
        expect(AuthServices::rememberedUsername())->toBe($expected);
    } finally {
        $_COOKIE = $saved;
    }
})->with([
    'written by user-manager' => [['modx_remember_manager' => 'admin'], 'admin'],
    'core name' => [['evo_remember_manager' => 'editor'], 'editor'],
    'core name first' => [['evo_remember_manager' => 'editor', 'modx_remember_manager' => 'admin'], 'editor'],
    'none' => [[], null],
    'not a string' => [['modx_remember_manager' => ['x']], null],
]);

// The login service writes one name; a cookie under the other one would keep filling in the form.
it('removes the remember cookie the login did not write', function (array $headers, array $expected) {
    $both = ['evo_remember_manager' => 'old-name', 'modx_remember_manager' => 'old-name'];

    expect(AuthServices::staleRememberCookies($headers, $both))->toBe($expected);
})->with([
    'pinned user-manager remembers a new name' => [
        ['Set-Cookie: modx_remember_manager=new-name; expires=Mon, 06 Dec 2027 15:00:00 GMT; Max-Age=31536000; path=/; HttpOnly'],
        ['evo_remember_manager'],
    ],
    'pinned user-manager forgets (unticked)' => [
        ['Set-Cookie: modx_remember_manager=deleted; expires=Thu, 01 Jan 1970 00:00:01 GMT; Max-Age=0; path=/'],
        ['evo_remember_manager'],
    ],
    'a writer of the core name' => [
        ['Set-Cookie: modx_remember_manager=deleted; Max-Age=0; path=/', 'Set-Cookie: evo_remember_manager=new-name; path=/'],
        ['modx_remember_manager'],
    ],
    'no remember cookie written' => [['Set-Cookie: evo_session=abc; path=/'], []],
]);

it('leaves cookies the browser does not have alone', function () {
    expect(AuthServices::staleRememberCookies(
        ['Set-Cookie: modx_remember_manager=new-name; path=/'],
        ['modx_remember_manager' => 'old-name']
    ))->toBe([]);
});
