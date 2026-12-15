<?php
// A signed-in session whose Laravel store expires (session.lifetime) or is deleted while the native session
// file still holds a copy, in a fresh process. CLI starts no native session: $_SESSION handed from one
// request to the next stands for the native file, as in session_requests_worker.php.
// argv: <EVO_SESSION:1|0> [IN_INSTALL_MODE:1|0]; with 0 the native session is the session (startCMSSession()), the store second.
// "elsewhere" cases: another web node, with a native copy of its own, served the session in between.
define('IN_MANAGER_MODE', false);
define('EVO_SESSION', ($argv[1] ?? '1') === '1');
define('IN_INSTALL_MODE', ($argv[2] ?? '0') === '1');
define('EVO_API_MODE', true);
define('EVO_CLASS', Illuminate\Container\Container::class);
require dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/includes/worker.runtime.php';
require_once dirname(__DIR__, 2) . '/functions/session_proxy.php';

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Session\SessionManager;

$directory = sys_get_temp_dir() . '/evo-session-expiry-' . bin2hex(random_bytes(8));
mkdir($directory);
register_shutdown_function(static function () use ($directory) {
    array_map('unlink', glob("$directory/*") ?: []);
    rmdir($directory);
});
$app = new Container();
$app->instance('config', new Repository(['session' => [
    'driver' => 'file', 'files' => $directory, 'lifetime' => 120, 'expire_on_close' => false,
    'lottery' => [0, 100], 'cookie' => 'evo_session', 'path' => '/', 'domain' => null, 'secure' => false,
    'http_only' => true, 'same_site' => 'lax',
]]));
$app->instance('files', new Filesystem());
Container::setInstance($app);
$GLOBALS['evo'] = $app;

$request = static function (callable $page, int $at) use ($app): array {
    $app->instance('session', $sessions = new SessionManager($app));
    $_SERVER['REQUEST_TIME'] = $at;
    foreach (['initialized' => false, 'synced' => false, 'nativeSnapshot' => [],
        'fingerprints' => [], 'shared' => []] as $property => $value) {
        (new ReflectionProperty(EvoSessionProxy::class, $property))->setValue(null, $value);
    }
    EvoSessionProxy::earlyInit();
    EvoSessionProxy::init();
    $store = $sessions->driver();
    $seen = $_SESSION;
    $page($store);
    EvoSessionProxy::syncBack();
    $_COOKIE['evo_session'] = $store->getId();

    return ['seen' => $seen, 'stored' => $store->all()];
};

$result = [];
foreach (['kept', 'expired', 'deleted', 'expired elsewhere', 'signed out elsewhere'] as $i => $case) {
    $_COOKIE['evo_session'] = str_repeat((string)$i, 40);
    $_SESSION = [];
    $first = $request(static function () {
        $_SESSION['mgrValidated'] = 1;
        $_SESSION['mgrInternalKey'] = 1;
        $_SESSION['visitor'] = 'x';
    }, 1000);
    $copy = $_SESSION;
    $file = $directory . '/' . $_COOKIE['evo_session'];
    if ($case === 'expired' || $case === 'expired elsewhere') {
        touch($file, time() - 3 * 3600);
        clearstatcache();
    } elseif ($case === 'deleted') {
        unlink($file);
    }
    if ($case === 'expired elsewhere') {
        $request(static fn () => null, 1500);
        $_SESSION = $copy;
    } elseif ($case === 'signed out elsewhere') {
        $request(static function () {
            unset($_SESSION['mgrValidated'], $_SESSION['mgrInternalKey']);
        }, 1500);
        $_SESSION = $copy;
    }
    $second = $request(static fn () => null, 2000);
    $result[$case] = [
        'token before' => $first['stored']['_token'] ?? null,
        'seen' => $second['seen'],
        'stored' => $second['stored'],
    ];
}

echo json_encode($result);
