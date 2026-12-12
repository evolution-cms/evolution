<?php

if (!defined('HTTPS_PORT')) {
    define('HTTPS_PORT', env('HTTPS_PORT', '443')); //$https_port
}

if (!defined('SESSION_STORAGE')) {
    define('SESSION_STORAGE', env('SESSION_STORAGE', 'default')); // $session_cookie_path
}

if (!defined('REDIS_HOST')) {
    define('REDIS_HOST', env('REDIS_HOST', '127.0.0.1')); // $session_cookie_path
}

if (!defined('REDIS_PORT')) {
    define('REDIS_PORT', env('REDIS_PORT', '6379')); // $session_cookie_path
}

if (!defined('SESSION_COOKIE_PATH')) {
    define('SESSION_COOKIE_PATH', env('SESSION_COOKIE_PATH', '')); // $session_cookie_path
}

if (!defined('SESSION_COOKIE_DOMAIN')) {
    define('SESSION_COOKIE_DOMAIN', env('SESSION_COOKIE_DOMAIN', '')); //$session_cookie_domain
}

if (!defined('SESSION_COOKIE_NAME')) {
    // For legacy extras not using startCMSSession
    define('SESSION_COOKIE_NAME', env('SESSION_COOKIE_NAME', genEvoSessionName())); // $site_sessionname
}

if (!defined('EVO_CLASS')) {
    define('EVO_CLASS', '\DocumentParser');
}

if (!defined('EVO_SITE_HOSTNAMES')) {
    // Also taken from the web server: `SetEnv EVO_SITE_HOSTNAMES example.com,www.example.com` in
    // the Apache vhost or .htaccess, `fastcgi_param` in nginx; mod_rewrite's E= flag delivers it as
    // REDIRECT_EVO_SITE_HOSTNAMES only, read first so the web server wins over .env either way (the
    // .env loader never overwrites a variable the server set). custom/define.php wins over both.
    // A client cannot set either name: request headers arrive as HTTP_*.
    define('EVO_SITE_HOSTNAMES', (string) env('REDIRECT_EVO_SITE_HOSTNAMES', env('EVO_SITE_HOSTNAMES', '')));
}

if (!defined('MGR_DIR')) {
    define('MGR_DIR', env('MGR_DIR', 'manager'));
}

if (!defined('EVO_SITE_URL') && is_cli()) {
    // A console command has no Host header to build the site URL from: EVO_SITE_URL in .env or the
    // environment names the site, as custom/define.php can. A web request keeps the host it asked for.
    $site_url = trim((string) env('EVO_SITE_URL', ''));
    if (preg_match('~^https?://[^/?#\s@]+(/[^?#\s]*)?$~i', $site_url)) {
        define('EVO_SITE_URL', rtrim($site_url, '/') . '/');
    }
    unset($site_url);
}

if (!defined('EVO_CORE_PATH')) {
    define('EVO_CORE_PATH', env('EVO_CORE_PATH', dirname(__DIR__) . '/'));
}

if (!defined('EVO_STORAGE_PATH')) {
    define('EVO_STORAGE_PATH', env('EVO_STORAGE_PATH', EVO_CORE_PATH . 'storage/'));
}

if (!defined('EVO_BASE_PATH') || !defined('EVO_BASE_URL')) {
    // automatically assign base_path and base_url
    $script_name = get_by_key(
        $_SERVER,
        ($_SERVER['PHP_SELF'] !== $_SERVER['SCRIPT_NAME'] && 'undefined' === php_sapi_name()) ?
            'PHP_SELF' : 'SCRIPT_NAME'
    );
    $is_file_path = false;
    if (is_cli()) {
        // On the console both are the path the command was started by, unless the script has set
        // one of them, to stand in for a web request.
        $urls = array_diff(
            [$_SERVER['PHP_SELF'], $_SERVER['SCRIPT_NAME']],
            [$_SERVER['SCRIPT_FILENAME'] ?? '', $_SERVER['argv'][0] ?? '']
        );
        $is_file_path = $urls === [];
        $script_name = $is_file_path ? $script_name : reset($urls);
        unset($urls);
    }
    $script_name = str_replace('\\', '/', dirname($script_name));

    if (substr($script_name, -1 - strlen(MGR_DIR)) === '/' . MGR_DIR ||
        strpos($script_name, '/' . MGR_DIR . '/') !== false
    ) {
        $separator = MGR_DIR;
    } elseif (strpos($script_name, '/assets/') !== false) {
        $separator = 'assets';
    } else {
        $separator = '';
    }

    if ($separator !== '') {
        $items = explode('/' . $separator, $script_name);
    } else {
        $items = [$script_name];
    }
    unset($script_name);

    if (count($items) > 1) {
        array_pop($items);
    }

    $url = implode($separator, $items);

    $base_url = rtrim(implode($separator, $items), '/') . '/';
    if ($is_file_path) {
        $base_url = rtrim((string) parse_url(defined('EVO_SITE_URL') ? EVO_SITE_URL : '/', PHP_URL_PATH), '/') . '/';
    }
    unset($separator, $is_file_path);

    unset($items);

    // The folder above core/. It used to be cut at the first MGR_DIR in the path, from when this
    // file lived under manager/: a manager renamed to "admin" in /home/admin/evolution made it /home/.
    $base_path = rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/') . '/';
}

if (!defined('EVO_CORE_PATH')) { define('EVO_CORE_PATH', $config['core'] . '/'); }
if (!defined('EVO_BASE_PATH')) { define('EVO_BASE_PATH', $base_path ?? null); }
if (!defined('EVO_BASE_URL')) { define('EVO_BASE_URL', $base_url ?? null); }

unset($base_path, $base_url);

if (!preg_match('/\/$/', EVO_BASE_PATH)) {
    throw new RuntimeException('Please, use trailing slash at the end of EVO_BASE_PATH');
}

if (!preg_match('/\/$/', EVO_BASE_URL)) {
    throw new RuntimeException('Please, use trailing slash at the end of EVO_BASE_URL');
}

if (!defined('EVO_MANAGER_PATH')) {
    define('EVO_MANAGER_PATH', EVO_BASE_PATH . MGR_DIR . '/');
}

if (!defined('EVO_SITE_URL')) {
    if (!isset($_SERVER['SERVER_PORT'])) {
        $_SERVER['SERVER_PORT'] = 80;
    }

    // Host is what the browser actually asked for, and behind a proxy or a
    // published container port it is the only view of the site that can be
    // reached again - SERVER_PORT is the port this process listens on, which
    // may be a different number entirely. So the host header decides both the
    // hostname and the port, and SERVER_PORT is consulted only when there is
    // no host header at all.
    $site_hostname = 'localhost';
    $site_port = null;
    $has_http_host = false;
    if (!is_cli() && !empty($_SERVER['HTTP_HOST'])) {
        // Anchored on purpose: str_replace(':' . SERVER_PORT, ...) turns
        // "localhost:8080" into "localhost80" whenever the server itself
        // listens on 80. The character sets are spelled out rather than
        // written as "everything up to the colon", because whatever lands here
        // is pasted into every URL the site emits: a header of
        // "localhost@evil.example" would otherwise become the userinfo of
        // http://localhost@evil.example/ and send the visitor elsewhere.
        // The two branches share no first character and neither repetition can
        // match the delimiter that follows it, so the match stays linear.
        $host_pattern = '/^(?:([A-Za-z0-9._-]+)|(\[[0-9A-Fa-f:.]+\]))(?::(\d{1,5}))?$/';
        if (preg_match($host_pattern, $_SERVER['HTTP_HOST'], $matches)) {
            $port = isset($matches[3]) && $matches[3] !== '' ? (int) $matches[3] : null;
            if ($port === null || ($port > 0 && $port <= 65535)) {
                $has_http_host = true;
                $site_hostname = $matches[1] !== '' ? $matches[1] : $matches[2];
                $site_port = $port;
            }
        }
        unset($host_pattern, $matches, $port);
    }

    // assign site_url
    if ((isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) === 'on') ||
        $_SERVER['SERVER_PORT'] == HTTPS_PORT ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    ) {
        $scheme = 'https';
        // HTTPS_PORT is where TLS is served (it tells https apart above); the port a URL may
        // leave out is still 443, so https on 8443 keeps its ":8443"
        $default_port = 443;
    } else {
        $scheme = 'http';
        $default_port = 80;
    }

    // A pinned host list decides the host and the port together: an entry without a port
    // stands for the scheme's default one, so a forged "trusted.host:9080" cannot point links
    // at another service on the trusted host. A request that matches no entry gets the first.
    $site_hostnames = array_values(array_filter(array_map('trim', explode(',', (string) EVO_SITE_HOSTNAMES)), 'strlen'));
    if ($site_hostnames !== []) {
        $requested = strtolower($site_hostname)
            . ($site_port !== null && $site_port !== $default_port ? ':' . $site_port : '');
        $pinned = null;
        foreach ($site_hostnames as $entry) {
            if (preg_match('/^(.+?)(?::(\d{1,5}))?$/', $entry, $matches)) {
                $entry_port = isset($matches[2]) && $matches[2] !== '' ? (int) $matches[2] : null;
                $entry_key = strtolower($matches[1])
                    . ($entry_port !== null && $entry_port !== $default_port ? ':' . $entry_port : '');
                $pinned = $pinned ?? [$matches[1], $entry_port];
                if ($entry_key === $requested) {
                    $pinned = [$site_hostname, $site_port];
                    break;
                }
            }
        }
        if ($pinned !== null) {
            [$site_hostname, $site_port] = $pinned;
            $has_http_host = true;
        }
        unset($requested, $pinned, $entry, $entry_port, $entry_key, $matches);
    }
    unset($site_hostnames);

    // A host header omits the port when it is the default one for the scheme,
    // so "no port here" is an answer rather than a gap to fill from SERVER_PORT.
    if (!$has_http_host) {
        $site_port = (int) $_SERVER['SERVER_PORT'];
    }

    $site_url = $scheme . '://' . $site_hostname;
    if ($site_port !== null && $site_port !== $default_port) {
        $site_url .= ':' . $site_port;
    }
    unset($site_hostname, $site_port, $has_http_host, $scheme, $default_port);

    $site_url .= EVO_BASE_URL;
}
if (!defined('EVO_SITE_URL')) { define('EVO_SITE_URL', $site_url ?? null); }
unset($site_url);

if (!preg_match('/\/$/', EVO_SITE_URL)) {
    throw new RuntimeException('Please, use trailing slash at the end of EVO_SITE_URL');
}

if (!defined('EVO_MANAGER_URL')) {
    define('EVO_MANAGER_URL', EVO_SITE_URL . MGR_DIR . '/');
}

// Must keep its first value: the sanitize helpers in core/functions/preload.php strip
// this seed back out, so a second, different seed would leave the marker in the output.
if (!defined('EVO_SANITIZE_SEED')) {
    // 13 hex digits (52 bits) fit an integer; a full md5 overflows base_convert(), which PHP 8.6 reports.
    define('EVO_SANITIZE_SEED', 'sanitize_seed_' . base_convert(substr(md5(__FILE__), 0, 13), 16, 36));
}

if (is_cli()) {
    if (!defined('EVO_CLI')) { define('EVO_CLI', true); }

    if (!(defined('EVO_BASE_PATH') || defined('EVO_BASE_URL'))) {
        throw new RuntimeException('Please, define EVO_BASE_PATH and EVO_BASE_URL on cli mode');
    }

    if (!defined('EVO_SITE_URL')) {
        throw new RuntimeException('Please, define EVO_SITE_URL on cli mode');
    }
}

/**
 * @deprecated
 * @since 3.5.5
 *
 * This block defines constants that will be permanently deleted. Please replace them in your code with appropriate options.
 *
 * @todo [remove@3.7] Remove in Evolution CMS 3.7
 */
if (!defined('MODX_CLASS')) {
    define('MODX_CLASS', EVO_CLASS);
}
if (!defined('MODX_SITE_HOSTNAMES')) {
    define('MODX_SITE_HOSTNAMES', EVO_SITE_HOSTNAMES);
}
if (!defined('MODX_BASE_PATH')) {
    define('MODX_BASE_PATH', EVO_BASE_PATH);
}
if (!defined('MODX_BASE_URL')) {
    define('MODX_BASE_URL', EVO_BASE_URL);
}
if (!defined('MODX_MANAGER_PATH')) {
    define('MODX_MANAGER_PATH', EVO_MANAGER_PATH);
}
if (!defined('MODX_SITE_URL')) {
    define('MODX_SITE_URL', EVO_SITE_URL);
}
if (!defined('MODX_MANAGER_URL')) {
    define('MODX_MANAGER_URL', EVO_MANAGER_URL);
}
if (!defined('MODX_SANITIZE_SEED')) {
    define('MODX_SANITIZE_SEED', EVO_SANITIZE_SEED);
}
