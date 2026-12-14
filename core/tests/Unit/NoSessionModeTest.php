<?php

use EvolutionCMS\Middleware\SessionProxy;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Constants are process-global, so every combination boots in its own PHP process.
function noSessionRun(string $noSession, string $manager): array
{
    $worker = dirname(__DIR__) . '/Mocks/no_session_worker.php';
    $out = evoRunPhp($worker, [$noSession, $manager]);
    $result = json_decode($out, true);
    expect($result)->toBeArray("worker output: $out");

    return $result;
}

test('NO_SESSION on the front end opens no store, writes nothing and drops the session middleware', function () {
    $r = noSessionRun('1', '0');

    expect($r['disabled'])->toBeTrue()
        ->and($r['store'])->toBe([])
        ->and($r['sessionIsArray'])->toBeTrue()
        ->and($r['middleware'])->toBe([SubstituteBindings::class]);
});

test('the manager keeps its session under NO_SESSION', function () {
    $r = noSessionRun('1', '1');

    expect($r['disabled'])->toBeFalse()
        ->and($r['store'])->toBe(['start', 'put', 'save'])
        ->and($r['middleware'])->toBe([StartSession::class, SessionProxy::class, SubstituteBindings::class, ShareErrorsFromSession::class]);
});

test('sessions stay on when NO_SESSION is absent or false', function () {
    foreach (['-', '0'] as $value) {
        $r = noSessionRun($value, '0');
        expect($r['disabled'])->toBeFalse()->and($r['store'])->toBe(['start', 'put', 'save']);
    }
});

test('front-end entry points and bootstrap honour the NO_SESSION gate', function () {
    $root = dirname(__DIR__, 3);
    expect(file_get_contents("$root/core/bootstrap.php"))->toContain('EvoSessionProxy::disabled()')
        ->and(file_get_contents("$root/core/src/Core.php"))->toContain('EvoSessionProxy::filterMiddleware(')
        ->and(file_get_contents("$root/core/src/Providers/TracyServiceProvider.php"))->toContain('EvoSessionProxy::disabled()');
});

// How often each way into a manager session wrote it: login() and loginByIdWithoutPipeline().
function noSessionLogin(string $noSession, string $manager, string $package): array
{
    $out = evoRunPhp(dirname(__DIR__) . '/Mocks/no_session_login_worker.php', [$noSession, $manager, $package]);
    $result = json_decode($out, true);
    expect($result)->toBeArray("worker output: $out");

    return $result;
}

test('a manager login under NO_SESSION writes its session once, whichever user-manager is installed', function (string $package) {
    // user-manager 1.0.15 wrote none once NO_SESSION was defined: every sign-in ended on the login page again
    expect(noSessionLogin('1', '1', $package))->toBe(['login' => 1, 'byId' => 1])
        ->and(noSessionLogin('0', '1', $package))->toBe(['login' => 1, 'byId' => 1])
        ->and(noSessionLogin('-', '1', $package))->toBe(['login' => 1, 'byId' => 1]);
})->with(['old', 'fixed']);

test('a front-end login under NO_SESSION still writes no session', function (string $package) {
    expect(noSessionLogin('1', '0', $package))->toBe(['login' => 0, 'byId' => 0])
        ->and(noSessionLogin('-', '0', $package))->toBe(['login' => 1, 'byId' => 1]);
})->with(['old', 'fixed']);
