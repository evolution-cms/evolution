<?php

use EvolutionCMS\Runtime\WorkerRuntime;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/includes/worker.runtime.php';

$mode = $argv[1];
if ($mode === 'secure-cookie') {
    define('EVO_CLASS', Container::class);
    define('IN_MANAGER_MODE', false);
    define('IN_INSTALL_MODE', false);
    define('EVO_API_MODE', true);
    $GLOBALS['evo'] = $app = new Container();
    $app->instance('path.storage', sys_get_temp_dir());
    $results = [];
    foreach (['', 'off', 'OFF', 'on'] as $https) {
        $_SERVER['HTTPS'] = $https;
        $_SERVER['SERVER_PORT'] = 80;
        $config = require dirname(__DIR__, 2) . '/config/session.php';
        $results[] = $config['secure'];
    }
    echo json_encode($results);
}
if ($mode === 'session-start') {
    if ($argv[2] === 'worker') {
        define('EVO_WORKER_MODE', true);
    }
    define('EVO_SESSION', $argv[3] === 'proxy');
    require dirname(__DIR__, 2) . '/functions/session_proxy.php';
    echo json_encode(EvoSessionProxy::startsAfterBoot());
}
if ($mode === 'classic-string' || $mode === 'classic-code') {
    evo_register_shutdown(static fn () => print('|shutdown'));
    evo_exit($mode === 'classic-string' ? 'body' : 7);
    echo 'unreachable';
}

if ($mode === 'keep-app') {
    define('EVO_CLASS', 'KeepProbeCore');
    class KeepProbeCore extends EvolutionCMS\Core
    {
        public int $initialized = 0;
        public function initialize()
        {
            $this->initialized++;
        }
    }
    WorkerRuntime::keepApplications(true);
    $boot = (new ReflectionClass(KeepProbeCore::class))->newInstanceWithoutConstructor();
    $boot->instance('config', new Repository(['app' => ['name' => 'boot']]));
    $boot->instance('events', new Illuminate\Events\Dispatcher($boot));
    $boot['events']->listen('boot.event', static fn () => 'boot');
    $results = [];
    WorkerRuntime::begin();
    WorkerRuntime::captureApplication($boot);
    foreach (['first', 'second'] as $request) {
        if ($request === 'second') {
            WorkerRuntime::begin();
        }
        $app = KeepProbeCore::getInstance();
        $results[] = [
            'same' => $app === $boot,
            'initialized' => $app->initialized,
            'container' => Container::getInstance() === $app,
            'config' => $app['config']->get('app.name'),
            'placeholder' => $app->placeholders['marker'] ?? null,
            'bound' => $app->bound('request.only'),
            'listeners' => count($app['events']->getListeners('boot.event')),
        ];
        $app['config']->set('app.name', 'dirty');
        $app->placeholders['marker'] = 'dirty';
        $app->instance('request.only', new stdClass());
        $app['events']->listen('boot.event', static fn () => 'request');
        WorkerRuntime::terminate();
        WorkerRuntime::releaseApplication();
    }
    echo json_encode($results);
}

if ($mode === 'keep-app-terminating' || $mode === 'classic-terminating') {
    define('EVO_CLASS', 'TerminatingProbeCore');
    final class TerminatingProbeLog
    {
        public static array $calls = [];
        public static bool $print = false;
        public static function add(string $call): void
        {
            self::$calls[] = $call;
            if (self::$print) {
                echo '|' . $call;
            }
        }
    }
    final class TerminatingProbeDependency
    {
        public function __construct(public string $name = 'injected') {}
    }
    final class TerminatingProbeListener
    {
        public function handle(TerminatingProbeDependency $dependency): void
        {
            TerminatingProbeLog::add('string:' . $dependency->name);
        }
    }
    final class TerminatingProbeProvider extends Illuminate\Support\ServiceProvider
    {
        public function boot(): void
        {
            $this->app->terminating(TerminatingProbeListener::class . '@handle');
            $this->app->terminating(static function (TerminatingProbeDependency $dependency): void {
                TerminatingProbeLog::add('closure:' . $dependency->name);
            });
        }
    }
    class TerminatingProbeCore extends EvolutionCMS\Core
    {
        public function initialize()
        {
            $this->scheduleTermination();
        }
    }
    $boot = (new ReflectionClass(TerminatingProbeCore::class))->newInstanceWithoutConstructor();
    $boot->instance(TerminatingProbeDependency::class, new TerminatingProbeDependency());
    $boot->instance('log', new class {
        public function error(string $message): void
        {
            TerminatingProbeLog::add('log:' . $message);
        }
    });
    $boot->register(new TerminatingProbeProvider($boot));
    $boot->boot();

    if ($mode === 'classic-terminating') {
        TerminatingProbeLog::$print = true;
        $sessions = sys_get_temp_dir() . '/evo-terminating-' . getmypid();
        @mkdir($sessions);
        session_save_path($sessions);
        session_start();
        $file = $sessions . '/sess_' . session_id();
        $boot->initialize();
        evo_register_shutdown(static function (): void {
            TerminatingProbeLog::add('shutdown');
            $_SESSION['user'] = 'alice';
        });
        $boot->terminating(static fn () => TerminatingProbeLog::add('request'));
        // A slow callback must not keep the session locked from the user's next request.
        $boot->terminating(static function () use ($file, $sessions): void {
            $saved = str_contains((string) @file_get_contents($file), 'alice') ? 'saved' : 'unsaved';
            TerminatingProbeLog::add('session:' . (session_status() === PHP_SESSION_ACTIVE ? 'open' : 'closed') . ':' . $saved);
            @unlink($file);
            @rmdir($sessions);
        });
        echo 'body';
        exit;
    }

    WorkerRuntime::keepApplications(true);
    WorkerRuntime::begin();
    WorkerRuntime::captureApplication($boot);
    $results = [];
    foreach (['first', 'second'] as $i => $request) {
        if ($i > 0) {
            WorkerRuntime::begin();
        }
        $app = TerminatingProbeCore::getInstance();
        evo_register_shutdown(static function (): void { TerminatingProbeLog::add('deferred'); });
        if ($request === 'first') {
            $app->terminating(static function (): void { throw new RuntimeException('request failed'); });
            $app->terminating(static function (): void { TerminatingProbeLog::add('request'); });
        }
        TerminatingProbeLog::$calls = [];
        WorkerRuntime::terminate();
        WorkerRuntime::releaseApplication();
        $results[$request] = TerminatingProbeLog::$calls;
    }
    echo json_encode($results);
}

if ($mode === 'keep-app-controller' || $mode === 'keep-app-model') {
    define('EVO_CLASS', 'KeepProbeCore');
    class KeepProbeCore extends EvolutionCMS\Core
    {
        public function initialize() {}
    }
    final class KeepProbeController
    {
        public static int $instances = 0;
        public function __construct(private Illuminate\Http\Request $request)
        {
            self::$instances++;
        }
        public function __invoke(): string
        {
            return $this->request->query('user') . ':' . $this->request->route('page');
        }
    }
    final class KeepProbeEvents
    {
        public static array $fired = [];
    }
    abstract class KeepProbeModel extends Illuminate\Database\Eloquent\Model
    {
        protected static function booted(): void
        {
            foreach (['creating', 'saving'] as $event) {
                static::registerModelEvent($event, static fn () => KeepProbeEvents::$fired[] = static::class . '.' . $event);
            }
            static::addGlobalScope('probe', static fn () => null);
        }
        public function fire(string $event): void
        {
            $this->fireModelEvent($event, false);
        }
    }
    final class KeepProbeBootModel extends KeepProbeModel {}
    final class KeepProbeLateModel extends KeepProbeModel {}

    WorkerRuntime::keepApplications(true);
    $boot = (new ReflectionClass(KeepProbeCore::class))->newInstanceWithoutConstructor();
    $boot->instance('events', new Illuminate\Events\Dispatcher($boot));
    $router = new Illuminate\Routing\Router($boot['events'], $boot);
    $router->get('/page/{page}', KeepProbeController::class);
    $boot->instance('router', $router);
    Illuminate\Database\Eloquent\Model::setEventDispatcher($boot['events']);
    new KeepProbeBootModel();
    WorkerRuntime::begin();
    WorkerRuntime::captureApplication($boot);
    $results = [];
    foreach (['alice', 'bob'] as $i => $user) {
        if ($i > 0) {
            WorkerRuntime::begin();
        }
        $app = KeepProbeCore::getInstance();
        if ($mode === 'keep-app-controller') {
            $request = Illuminate\Http\Request::create('/page/' . ($i + 1) . '?user=' . $user);
            $app->instance('request', $request);
            $app->alias('request', Illuminate\Http\Request::class);
            $results[] = [$app['router']->dispatch($request)->getContent(), KeepProbeController::$instances];
        } else {
            KeepProbeEvents::$fired = [];
            foreach ([new KeepProbeBootModel(), new KeepProbeLateModel()] as $model) {
                $model->fire('saving');
                $model->fire('creating');
            }
            $results[] = [KeepProbeEvents::$fired, array_keys((new KeepProbeLateModel())->getGlobalScopes())];
        }
        WorkerRuntime::terminate();
        WorkerRuntime::releaseApplication();
    }
    echo json_encode($results);
}

if ($mode === 'keep-app-db-handles') {
    define('EVO_CLASS', 'KeepHandlesCore');
    class KeepHandlesCore extends EvolutionCMS\Core
    {
        public function initialize() {}
    }
    WorkerRuntime::keepApplications(true);
    $boot = (new ReflectionClass(KeepHandlesCore::class))->newInstanceWithoutConstructor();
    $boot->instance('config', new Repository([
        'database' => ['default' => 'probe', 'connections' => ['probe' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]],
    ]));
    $boot->instance('events', new Illuminate\Events\Dispatcher($boot));
    $boot->instance('db', new Illuminate\Database\DatabaseManager($boot, new Illuminate\Database\Connectors\ConnectionFactory($boot)));
    WorkerRuntime::begin();
    WorkerRuntime::captureApplication($boot);
    $connection = $boot['db']->connection();
    $write = $connection->getPdo();
    $read = new PDO('sqlite::memory:');
    $direct = new PDO('sqlite::memory:');
    $connection->setReadPdo($read)->setDirectPdo($direct);
    $read->beginTransaction();
    $direct->beginTransaction();
    $level = $connection->transactionLevel();
    WorkerRuntime::terminate();
    WorkerRuntime::releaseApplication();
    $open = ['read' => $read->inTransaction(), 'direct' => $direct->inTransaction()];

    WorkerRuntime::begin();
    $next = $boot['db']->connection();
    $reused = $next->getRawPdo() === $write && $next->getRawReadPdo() === $read && $next->getRawDirectPdo() === $direct;
    $opened = 0;
    $next->setReadPdo(static function () use (&$opened) { $opened++; return new PDO('sqlite::memory:'); });
    $next->setDirectPdo(static function () use (&$opened) { $opened++; return new PDO('sqlite::memory:'); });
    WorkerRuntime::terminate();
    WorkerRuntime::releaseApplication();
    echo json_encode(['level' => $level, 'open' => $open, 'reused' => $reused, 'opened' => $opened]);
}

if ($mode === 'keep-app-db' || $mode === 'fresh-app-db') {
    define('EVO_CLASS', 'KeepProbeCore');
    class KeepProbeCore extends EvolutionCMS\Core
    {
        public function initialize() {}
    }
    $kept = $mode === 'keep-app-db';
    WorkerRuntime::keepApplications($kept);
    $boot = (new ReflectionClass(KeepProbeCore::class))->newInstanceWithoutConstructor();
    $boot->instance('config', new Repository([
        'database' => ['default' => 'probe', 'connections' => ['probe' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]],
    ]));
    $boot->instance('events', new Illuminate\Events\Dispatcher($boot));
    $boot->instance('db', new Illuminate\Database\DatabaseManager($boot, new Illuminate\Database\Connectors\ConnectionFactory($boot)));
    WorkerRuntime::begin();
    if ($kept) {
        WorkerRuntime::captureApplication($boot);
    } else {
        $GLOBALS['evo'] = $boot;
    }
    $results = [];
    foreach (['laravel', 'native', 'read'] as $i => $request) {
        if ($i > 0) {
            WorkerRuntime::begin();
        }
        $connection = $boot['db']->connection();
        $pdo = $connection->getPdo();
        $results[$request]['pdo'] = spl_object_id($pdo);
        if ($request === 'laravel') {
            $connection->statement('create table probe (id integer)');
            $connection->insert('insert into probe values (1)');
            $connection->enableQueryLog();
            $connection->beginTransaction();
            $connection->insert('insert into probe values (2)');
        } elseif ($request === 'native') {
            $pdo->beginTransaction();
            $connection->insert('insert into probe values (3)');
        } else {
            $results[$request]['rows'] = array_map(static fn ($row) => $row->id, $connection->select('select id from probe'));
            $results[$request]['level'] = $connection->transactionLevel();
        }
        $logged = count($connection->getQueryLog());
        WorkerRuntime::terminate();
        WorkerRuntime::releaseApplication();
        $results[$request]['tracked'] = $kept ? count($boot['db']->getConnections()) : 0;
        $results[$request] += [
            'logged' => $logged,
            'log' => count($connection->getQueryLog()),
            'inTransaction' => $pdo->inTransaction(),
            'open' => $connection->getRawPdo() !== null,
        ];
        unset($pdo);
        if (!$kept) {
            break;
        }
    }
    echo json_encode($results);
}

if ($mode === 'session') {
    define('IN_MANAGER_MODE', false);
    define('IN_INSTALL_MODE', false);
    define('EVO_API_MODE', true);
    define('EVO_SESSION', true);
    define('EVO_CLASS', Container::class);
    require dirname(__DIR__, 2) . '/functions/session_proxy.php';
    class WorkerSessionStore
    {
        public array $data;
        public int $saves = 0;
        public function __construct(string $name) { $this->data = ['user' => $name]; }
        public function isStarted(): bool { return true; }
        public function getId(): string { return 'test-session'; }
        public function all(): array { return $this->data; }
        public function put($key, $value): void { $this->data[$key] = $value; }
        public function forget($key): void { unset($this->data[$key]); }
        public function save(): void { $this->saves++; }
    }
    $results = [];
    foreach (['alice', 'bob'] as $user) {
        WorkerRuntime::begin();
        $_COOKIE = [];
        $_SESSION = [];
        $store = new WorkerSessionStore($user);
        $GLOBALS['evo'] = $app = new Container();
        Container::setInstance($app);
        $app->instance('config', new Repository(['session' => ['cookie' => 'evo_session']]));
        $app->instance('session', $store);
        EvoSessionProxy::init();
        $_SESSION['changed'] = $user;
        WorkerRuntime::terminate();
        $results[] = ['session' => $_SESSION['user'], 'saved' => $store->data['changed'], 'saves' => $store->saves];
        WorkerRuntime::releaseApplication();
    }
    echo json_encode($results);
}
