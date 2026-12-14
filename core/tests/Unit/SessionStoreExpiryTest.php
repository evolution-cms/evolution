<?php

// The native session file only mirrors the Laravel store and can outlive it: its garbage collection runs on
// its own, while the store expires after session.lifetime. Brought back, the copy kept the manager signed in
// with a new CSRF token, so every open page, the logout link and the login form were refused for good. On
// several web nodes each keeps its own copy.

function sessionAfterStoreLoss(string $evoSession = '1', string $install = '0'): array
{
    $out = evoRunPhp(dirname(__DIR__) . '/Mocks/session_expired_store_worker.php', [$evoSession, $install]);
    $result = json_decode($out, true);
    expect($result)->toBeArray("worker output: $out");

    return $result;
}

test('a session whose store is still there keeps everything, its token included', function () {
    $kept = sessionAfterStoreLoss()['kept'];

    expect($kept['seen']['mgrValidated'])->toBe(1)
        ->and($kept['seen']['visitor'])->toBe('x')
        ->and($kept['seen']['evo.session.created.time'])->toBe(1000)
        ->and($kept['seen']['_token'])->toBe($kept['token before']);
});

test('a store that expired or was deleted is not filled again from the native copy', function (string $case) {
    $lost = sessionAfterStoreLoss()[$case];

    expect($lost['seen'])->not->toHaveKeys(['mgrValidated', 'mgrInternalKey', 'visitor'])
        ->and($lost['stored'])->not->toHaveKeys(['mgrValidated', 'mgrInternalKey', 'visitor'])
        ->and($lost['seen']['evo.session.created.time'])->toBe(2000)
        ->and($lost['seen']['_token'])->not->toBe($lost['token before']);
})->with(['expired', 'deleted']);

test('a native copy on another node brings back nothing its store no longer holds', function () {
    $result = sessionAfterStoreLoss();
    $expired = $result['expired elsewhere'];
    $signedOut = $result['signed out elsewhere'];

    expect($expired['seen'])->not->toHaveKeys(['mgrValidated', 'mgrInternalKey', 'visitor'])
        ->and($expired['stored'])->not->toHaveKeys(['mgrValidated', 'mgrInternalKey', 'visitor'])
        ->and($expired['seen']['evo.session.created.time'])->toBe(1500)
        ->and($signedOut['seen'])->not->toHaveKeys(['mgrValidated', 'mgrInternalKey'])
        ->and($signedOut['stored'])->not->toHaveKeys(['mgrValidated', 'mgrInternalKey'])
        ->and($signedOut['seen']['visitor'])->toBe('x')
        ->and($signedOut['seen']['evo.session.created.time'])->toBe(1000);
});

test('without EVO_SESSION the native session is the session, and an empty store takes it over', function (string $case) {
    $native = sessionAfterStoreLoss('0')[$case];

    expect($native['seen']['mgrValidated'])->toBe(1)
        ->and($native['seen']['visitor'])->toBe('x')
        ->and($native['stored']['mgrValidated'])->toBe(1);
})->with(['kept', 'expired', 'deleted']);

test('the web installer keeps what it holds in the native session', function () {
    // it keeps the database credentials there, and boots the core in the same request
    $installer = sessionAfterStoreLoss('1', '1')['expired'];

    expect($installer['seen']['visitor'])->toBe('x')
        ->and($installer['stored']['visitor'])->toBe('x');
});
