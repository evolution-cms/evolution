<?php

class EvoSessionProxy
{
    /**
     * @var bool
     */
    private static bool $initialized = false;

    /**
     * @var bool
     */
    private static bool $synced = false;

    /**
     * @var bool
     */
    private static bool $shutdownRegistered = false;

    /**
     * @var bool  Tracks whether saveAndEmitCookie() already ran, so the shutdown handler does not attempt a second save/emit.
     */
    private static bool $cookieEmitted = false;

    /**
     * @var bool  The page relies on the session, so a response that bypasses StartSession has to carry the cookie itself.
     */
    private static bool $cookieWanted = false;

    /**
     * @var array<array-key, mixed> $_SESSION as init() left it.
     */
    private static array $nativeSnapshot = [];

    /**
     * @var array<array-key, string|null> The arrays and objects of the snapshot, serialized: an object in
     *                                    them can change in place.
     */
    private static array $fingerprints = [];

    /**
     * @var array<array-key, bool> Whether the store holds the same of them, down to the object instances.
     */
    private static array $shared = [];

    public static function resetForWorker(): void
    {
        self::$initialized = false;
        self::$synced = false;
        self::$shutdownRegistered = false;
        self::$cookieEmitted = false;
        self::$cookieWanted = false;
        self::$nativeSnapshot = [];
        self::$fingerprints = [];
        self::$shared = [];
    }

    /**
     * NO_SESSION (core/custom/define.php) disables the visitor session entirely: no store, no cookie.
     * The manager always keeps its session.
     */
    public static function disabled(): bool
    {
        return defined('NO_SESSION') && NO_SESSION && !(defined('IN_MANAGER_MODE') && IN_MANAGER_MODE);
    }

    /**
     * A worker starts the native session (EVO_SESSION=false) in Core::initialize(), once the providers
     * have booted: a kept application would otherwise keep what its first visitor's session held.
     */
    public static function startsAfterBoot(): bool
    {
        return defined('EVO_WORKER_MODE') && EVO_WORKER_MODE && !(defined('EVO_SESSION') && EVO_SESSION);
    }

    /**
     * Drops the session middleware from a front-end group while sessions are disabled,
     * and with it what reads the store: ShareErrorsFromSession would throw
     * "Session store not set on request" on every routed front-end request.
     * @param string[] $middleware
     * @return string[]
     */
    public static function filterMiddleware(array $middleware): array
    {
        if (!self::disabled()) {
            return $middleware;
        }

        return array_values(array_filter($middleware, static fn ($m) => !in_array($m, [
            \Illuminate\Session\Middleware\StartSession::class,
            \EvolutionCMS\Middleware\SessionProxy::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ], true)));
    }

    /**
     * Early init - before Laravel middleware.
     * Ensure $_SESSION is an array (do NOT overwrite if already initialized).
     */
    public static function earlyInit(): void
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }

        $createdKey = 'evo.session.created.time';
        if (!isset($_SESSION[$createdKey])) {
            $_SESSION[$createdKey] = $_SERVER['REQUEST_TIME'] ?? time();
        }
    }

    /**
     * Init - after Laravel StartSession middleware.
     */
    public static function init(): void
    {
        if (self::$initialized || self::disabled()) {
            self::earlyInit();
            // StartSession reads a store init() has started once more: it has copies of the objects then.
            self::noteShared();
            return;
        }

        $store = self::getLaravelSessionStore();
        if ($store === null) {
            return;
        }

        self::ensureLaravelSessionStarted($store);
        self::migrateLegacySessionIfNeeded($store);

        // Start PHP session with cookies disabled (Laravel owns the cookie).
        // Skipped on CLI: there are no headers to send there, and the merge
        // below fills $_SESSION either way. The CLI installer reaches this
        // after it has printed, so each call would only warn.
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_cookies', '0');
            if (!defined('PHP_VERSION_ID') || PHP_VERSION_ID < 80400) {
                ini_set('session.use_only_cookies', '0');
            }
            $sessionId = $store->getId();
            if (is_string($sessionId) && $sessionId !== '') {
                session_id($sessionId);
            }
            @session_start();
        }

        $earlyData = (isset($_SESSION) && is_array($_SESSION)) ? $_SESSION : [];
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }

        // Laravel → $_SESSION (Laravel wins on conflicts).
        $laravelData = $store->all();
        // The web installer keeps its own data (database credentials) in the native session, and boots the core in it.
        if (defined('EVO_SESSION') && EVO_SESSION && !(defined('IN_INSTALL_MODE') && IN_INSTALL_MODE)) {
            // With EVO_SESSION the store is the session. The native session only mirrors it: each request writes
            // it back, every web node its own copy, and its garbage collection runs apart from session.lifetime.
            // A copy can outlive the store or keep what another node's store dropped; brought back, it would sign
            // a manager in again with a new CSRF token. So it adds no key, but the creation time: kept for a
            // session the store holds, now for one it has no more (new, expired or destroyed). (Without
            // EVO_SESSION the native session is the session, and the store takes it over.)
            $_SESSION = [];
            $createdKey = 'evo.session.created.time';
            if (!isset($earlyData[$createdKey])) {
                $earlyData = [];
            } elseif (self::holdsNoSession($laravelData)) {
                $earlyData = [$createdKey => (int) ($_SERVER['REQUEST_TIME'] ?? time())];
            } else {
                $earlyData = [$createdKey => $earlyData[$createdKey]];
            }
        }
        foreach ($laravelData as $key => $value) {
            $_SESSION[$key] = $value;
        }

        // A session stored before dotted keys were flat has its creation time nested; without it, the
        // session would look newer than an install it is older than (ManagerTheme::isAuthManager()).
        $createdAt = $laravelData['evo']['session']['created']['time'] ?? null;
        if (is_numeric($createdAt)) {
            $earlyData['evo.session.created.time'] = min((int) $createdAt, (int) ($earlyData['evo.session.created.time'] ?? $createdAt));
        }

        // Merge back early data for keys not present in Laravel.
        foreach ($earlyData as $key => $value) {
            if (!array_key_exists($key, $laravelData)) {
                $_SESSION[$key] = $value;
                self::put($store, $key, $value);
            }
        }

        self::$nativeSnapshot = self::$fingerprints = [];
        // Key by key: a copy of the whole array would share a key some code holds a reference to.
        foreach ($_SESSION as $key => $value) {
            if (self::isInternalKey((string) $key)) {
                continue;
            }
            self::$nativeSnapshot[$key] = $value;
            if (is_array($value) || is_object($value)) {
                self::$fingerprints[$key] = self::fingerprint($value);
            }
        }
        self::noteShared();

        self::$initialized = true;

        if (!self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            evo_register_shutdown([self::class, 'syncBackAtShutdown']);
        }
    }

    /**
     * Sync back - before response - and save the store, or with $persist=false drop the session.
     */
    public static function syncBack(bool $persist = true): void
    {
        $store = self::syncStore();
        if ($store === null) {
            return;
        }

        if ($persist) {
            $store->save();
        } elseif (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Carry what native code changed in $_SESSION since init() over to the store, without saving it.
     * A value Laravel created, changed or removed during the request is kept.
     *
     * @return object|null the store, unless it was synced before
     */
    public static function syncStore()
    {
        if (!self::$initialized || self::$synced) {
            return null;
        }

        self::$synced = true;

        $store = self::getLaravelSessionStore();
        if ($store === null) {
            return null;
        }

        foreach ($_SESSION as $key => $value) {
            if (!self::isInternalKey((string) $key) && self::nativeKeyChanged((string) $key, $value)) {
                self::put($store, $key, $value);
            }
        }

        // Only a key the store still has: forget() takes a missing one with a dot for a nested value.
        foreach (array_diff_key(self::$nativeSnapshot, $_SESSION) as $key => $value) {
            if (array_key_exists($key, $store->all())) {
                $store->forget($key);
            }
        }

        self::expireNestedFlash($store);

        // The native session keeps no key the store drops, now or when save() ages the flash data:
        // the next init() would take it for a new one.
        $kept = $store->all();
        \Illuminate\Support\Arr::forget($kept, $kept['_flash']['old'] ?? []);
        foreach (array_keys($_SESSION) as $key) {
            if ($key !== '_token' && !array_key_exists($key, $kept)) {
                unset($_SESSION[$key]);
            }
        }

        return $store;
    }

    /**
     * The sync of a request that ends in exit(), past the StartSession middleware.
     *
     * @param list<string>|null $responseHeaders headers_list() unless given
     */
    public static function syncBackAtShutdown(?array $responseHeaders = null): void
    {
        // Output that is still buffered has not sent the headers yet. A routed response was synced
        // by the middleware, and its cookie is StartSession's.
        if (!self::$synced) {
            self::emitWantedCookie();
        }
        self::syncBack(!self::isUnreachable($responseHeaders ?? headers_list()));
    }

    /**
     * Whether nothing can read this session back: a visitor's page on which no session cookie
     * came in and none goes out, or a console command, which has no cookie at all (artisan runs in
     * manager mode, so every run, each scheduler tick included, stored one). Every such hit would
     * otherwise leave a session behind.
     * A worker emits the cookie of every session after its shutdown jobs (saveAndEmitCookie()).
     *
     * @param list<string> $responseHeaders
     */
    private static function isUnreachable(array $responseHeaders): bool
    {
        if (class_exists(\EvolutionCMS\Runtime\WorkerRuntime::class, false)
            && \EvolutionCMS\Runtime\WorkerRuntime::active()) {
            return false;
        }

        if (function_exists('is_cli') && is_cli()) {
            return true;
        }

        if (defined('IN_MANAGER_MODE') && IN_MANAGER_MODE) {
            return false;
        }

        $cookieName = self::getLaravelSessionCookieName();
        if (!$cookieName || isset($_COOKIE[$cookieName])) {
            return false;
        }

        foreach ($responseHeaders as $header) {
            if (stripos($header, 'Set-Cookie: ' . $cookieName . '=') === 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return object|null
     */
    private static function getLaravelSessionStore()
    {
        if (!function_exists('app')) {
            return null;
        }

        $app = app();
        if (!is_object($app) || !method_exists($app, 'has') || !$app->has('session')) {
            return null;
        }

        try {
            $manager = app('session');
        } catch (\Throwable $exception) {
            return null;
        }

        if (is_object($manager) && method_exists($manager, 'driver')) {
            $store = $manager->driver();
        } else {
            $store = $manager;
        }

        if (!is_object($store) || !method_exists($store, 'all') || !method_exists($store, 'getId')) {
            return null;
        }

        return $store;
    }

    /**
     * A key of $_SESSION is flat, but the store's put() nests one with a dot: the value would come
     * back under another key and overwrite what is stored under the first part of its name.
     *
     * @param object $store
     * @param int|string $key
     * @param mixed $value
     */
    private static function put($store, $key, $value): void
    {
        if (!$store instanceof \Illuminate\Session\Store || !str_contains((string) $key, '.')) {
            $store->put($key, $value);
            return;
        }

        (function () use ($key, $value): void {
            $this->attributes[$key] = $value;
        })->call($store);
    }

    /**
     * flash('shop.cart') stores a nested value. Once $_SESSION['shop.cart'] is stored as well, save()
     * would forget that one instead, and the flashed value would stay for good.
     *
     * @param object $store
     */
    private static function expireNestedFlash($store): void
    {
        $expiring = $store->all()['_flash']['old'] ?? [];
        $kept = [];
        foreach ($expiring as $key) {
            if (str_contains((string) $key, '.') && array_key_exists($key, $store->all())) {
                $value = $store->all()[$key];
                $store->forget($key);
                $store->forget($key);
                self::put($store, $key, $value);
                continue;
            }
            $kept[] = $key;
        }

        if ($kept !== $expiring) {
            $store->put('_flash.old', $kept);
        }
    }

    /**
     * @param object $store
     * @return void
     */
    private static function ensureLaravelSessionStarted($store): void
    {
        if (method_exists($store, 'isStarted') && $store->isStarted()) {
            return;
        }

        $cookieName = self::getLaravelSessionCookieName();
        $cookieId = self::getCookieValue($cookieName);
        if (is_string($cookieId) && $cookieId !== '') {
            if (method_exists($store, 'setId')) {
                $store->setId($cookieId);
            }
        }

        if (method_exists($store, 'start')) {
            $store->start();
        }
    }

    /**
     * @param object $store
     * @return void
     */
    private static function migrateLegacySessionIfNeeded($store): void
    {
        $laravelCookie = self::getLaravelSessionCookieName();
        if (!empty($_COOKIE[$laravelCookie])) {
            return;
        }

        $legacyCookie = defined('SESSION_COOKIE_NAME') ? SESSION_COOKIE_NAME : 'EVOSESSID';
        $legacyId = self::getCookieValue($legacyCookie);
        if (!is_string($legacyId) || $legacyId === '') {
            return;
        }

        $payload = self::readLegacySessionPayload($legacyId);
        if ($payload === null || $payload === '') {
            return;
        }

        $legacyData = self::decodeSessionPayload($payload);
        if (!is_array($legacyData) || $legacyData === []) {
            return;
        }

        $existing = $store->all();
        foreach ($legacyData as $key => $value) {
            if (!array_key_exists($key, $existing)) {
                self::put($store, $key, $value);
            }
        }
        $store->save();

        // Expire legacy cookie after successful migration.
        setcookie($legacyCookie, '', time() - 3600, '/');
        unset($_COOKIE[$legacyCookie]);
    }

    /**
     * @param string $sessionId
     * @return string|null
     */
    private static function readLegacySessionPayload(string $sessionId): ?string
    {
        // The cookie becomes part of a file name; Windows resolves "sess_\..\" even without a sess_ folder.
        if (preg_match('/^[A-Za-z0-9,-]{1,256}$/', $sessionId) !== 1) {
            return null;
        }

        $savePath = session_save_path();
        if (!is_string($savePath) || $savePath === '') {
            $savePath = sys_get_temp_dir();
        }

        $parts = explode(';', $savePath);
        $path = end($parts);
        if (!is_string($path) || $path === '') {
            return null;
        }

        $file = rtrim($path, "/\\") . DIRECTORY_SEPARATOR . 'sess_' . $sessionId;
        if (!is_file($file) || !is_readable($file)) {
            return null;
        }

        $payload = file_get_contents($file);
        return ($payload === false) ? null : $payload;
    }

    /**
     * @param string $payload
     * @return array
     */
    private static function decodeSessionPayload(string $payload): array
    {
        $backup = $_SESSION ?? null;
        $_SESSION = [];
        $ok = @session_decode($payload);
        $decoded = ($ok === false) ? [] : $_SESSION;

        if ($backup === null) {
            unset($_SESSION);
        } else {
            $_SESSION = $backup;
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Sync $_SESSION to the Laravel session store and emit the session cookie header.
     *
     * Must be called BEFORE any header() / exit() that bypasses the middleware stack
     * (e.g. sendRedirect on a fresh session where the browser has no evo_session cookie yet).
     */
    public static function saveAndEmitCookie(): void {
        if (!self::$initialized) {
            return;
        }

        // Sync data first (marks self::$synced = true so shutdown won't double-save).
        if (!self::$cookieEmitted) {
            self::syncBack();
        }

        self::$cookieEmitted = self::emitCookie() || self::$cookieEmitted;
    }

    /**
     * The page relies on the session: its visitor has to come back with the cookie.
     */
    public static function wantCookie(): void
    {
        self::$cookieWanted = true;
    }

    /**
     * Send the cookie a page asked for with wantCookie(), and leave the session open.
     *
     * Only for a response that bypasses the StartSession middleware: a document or an early exit.
     * A routed response gets its cookie from StartSession.
     */
    public static function emitWantedCookie(): void
    {
        if (self::$initialized && self::$cookieWanted && !isset($_COOKIE[self::getLaravelSessionCookieName()])) {
            self::emitCookie();
        }
    }

    private static function emitCookie(): bool
    {
        $store = self::getLaravelSessionStore();
        if ($store === null) {
            return false;
        }

        $cookieName = self::getLaravelSessionCookieName();
        $sessionId  = $store->getId();

        if (!$cookieName || !$sessionId || headers_sent()) {
            return false;
        }

        // The response may carry this id already.
        foreach (headers_list() as $header) {
            if (stripos($header, 'Set-Cookie: ' . $cookieName . '=' . rawurlencode($sessionId) . ';') === 0) {
                return false;
            }
        }

        // Only emit when the browser does not already carry this exact session id,
        // or when it carries a different one (session was regenerated).
        if (isset($_COOKIE[$cookieName]) && $_COOKIE[$cookieName] === $sessionId) {
            return false;
        }

        $config   = function_exists('config') ? (array) config('session', []) : [];
        $lifetime = isset($config['lifetime']) ? (int) $config['lifetime'] * 60 : 0;

        $secure = (bool) ($config['secure'] ?? (
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['SERVER_PORT'])
                && (int) $_SERVER['SERVER_PORT'] === (int) (defined('HTTPS_PORT') ? HTTPS_PORT : 443))
        ));

        setcookie(
            $cookieName,
            $sessionId,
            [
                'expires'  => $lifetime ? time() + $lifetime : 0,
                'path'     => $config['path']      ?? '/',
                'domain'   => $config['domain']    ?? '',
                'secure'   => $secure,
                'httponly' => (bool) ($config['http_only'] ?? true),
                'samesite' => $config['same_site'] ?? 'Lax',
            ]
        );

        return true;
    }

    /**
     * @return string
     */
    private static function getLaravelSessionCookieName(): string
    {
        if (function_exists('config')) {
            return (string)config('session.cookie', 'evo_session');
        }
        return 'evo_session';
    }

    /**
     * @param string $name
     * @return string|null
     */
    private static function getCookieValue(string $name): ?string
    {
        if (!isset($_COOKIE[$name])) {
            return null;
        }
        $value = $_COOKIE[$name];
        return is_string($value) ? $value : null;
    }

    /**
     * The keys Illuminate\Session\Store writes and ages itself (CSRF token, flash bags, old
     * input, previous URL): a copy of them in $_SESSION is stale by the time it would be synced back.
     */
    private const LARAVEL_KEYS = ['_token', '_flash', '_previous', '_old_input'];

    /**
     * @param string $key
     * @return bool
     */
    private static function isInternalKey(string $key): bool
    {
        return in_array($key, self::LARAVEL_KEYS, true);
    }

    /**
     * Whether the store has no session: new, expired or destroyed. Store::start() gives even such a store a
     * CSRF token; nothing else of it is left.
     */
    private static function holdsNoSession(array $laravelData): bool
    {
        return array_diff(array_keys($laravelData), self::LARAVEL_KEYS) === [];
    }

    private static function noteShared(): void
    {
        if (self::$fingerprints === []) {
            return;
        }

        $stored = self::getLaravelSessionStore()?->all() ?? [];
        foreach (self::$fingerprints as $key => $fingerprint) {
            self::$shared[$key] = array_key_exists($key, $stored) && $stored[$key] === self::$nativeSnapshot[$key];
        }
    }

    /**
     * @param mixed $value
     */
    private static function nativeKeyChanged(string $key, $value): bool
    {
        if (!array_key_exists($key, self::$nativeSnapshot)) {
            return true;
        }

        $same = $value === self::$nativeSnapshot[$key];
        // Changed in place, a shared object is in the store already, unless Laravel code dropped or replaced it.
        if (!array_key_exists($key, self::$fingerprints) || ($same && self::$shared[$key])) {
            return !$same;
        }

        $before = self::$fingerprints[$key];

        return $before === null || $before !== self::fingerprint($value);
    }

    /**
     * Serialized; null when it cannot be.
     *
     * @param mixed $value
     */
    private static function fingerprint($value): ?string
    {
        try {
            return serialize($value);
        } catch (\Throwable $exception) {
            return null;
        }
    }
}
