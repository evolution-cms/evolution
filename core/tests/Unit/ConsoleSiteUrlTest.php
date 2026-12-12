<?php

/*
 * A console command has no URL of its own: SCRIPT_NAME is the path it was started by. Taken for a URL it
 * made http://localhostcore/ of "php core/artisan" and http://localhost./ of "php artisan", and with a port
 * in EVO_SITE_HOSTNAMES a site URL Symfony refuses ("Invalid URI."), so that artisan did not start.
 */

/**
 * @param array<string, string> $constants defined before define.inc.php, as custom/define.php does
 * @param array<string, string> $server set by the script itself, as one that stands in for a web request does
 * @param array<string, string> $env environment variables, as .env sets them
 * @return array{base: string, site: string, manager: string}
 */
function consoleUrls(string $cwd, string $script, array $constants = [], array $server = [], array $env = []): array
{
    $repo = dirname(__DIR__, 3);
    $site = str_replace('\\', '/', realpath(sys_get_temp_dir())) . '/evo-console-url-' . bin2hex(random_bytes(6));
    mkdir($site . '/core/includes', 0777, true);
    mkdir($site . '/manager');
    copy($repo . '/core/includes/define.inc.php', $site . '/core/includes/define.inc.php');

    $code = '<?php' . "\n";
    foreach ($server as $key => $value) {
        $code .= '$_SERVER[' . var_export($key, true) . '] = ' . var_export($value, true) . ';' . "\n";
    }
    foreach ($env as $key => $value) {
        $code .= 'putenv(' . var_export($key . '=' . $value, true) . ');' . "\n";
    }
    foreach ($constants + ['IN_INSTALL_MODE' => false, 'IN_MANAGER_MODE' => true, 'EVO_API_MODE' => true] as $name => $value) {
        $code .= 'define(' . var_export($name, true) . ', ' . var_export($value, true) . ');' . "\n";
    }
    foreach (['vendor/autoload.php', 'functions/helper.php', 'functions/preload.php'] as $file) {
        $code .= 'require ' . var_export($repo . '/core/' . $file, true) . ';' . "\n";
    }
    $code .= 'require ' . var_export($site . '/core/includes/define.inc.php', true) . ';' . "\n"
        . 'echo json_encode(["base" => EVO_BASE_URL, "site" => EVO_SITE_URL, "manager" => EVO_MANAGER_URL]);';
    foreach (['core/command.php', 'manager/command.php'] as $file) {
        file_put_contents($site . '/' . $file, $code);
    }

    $before = getcwd();
    try {
        chdir($site . $cwd);
        $output = evoRunPhp(str_replace('{site}', $site, $script), [], $status);
        expect($status)->toBe(0, $output);

        return json_decode(trim($output), true, 512, JSON_THROW_ON_ERROR);
    } finally {
        chdir($before);
        (new \Illuminate\Filesystem\Filesystem())->deleteDirectory($site);
    }
}

dataset('ways to start a command', [
    'from the site root' => ['', 'core/command.php'],
    'from the site root, dotted' => ['', './core/command.php'],
    'from core' => ['/core', 'command.php'],
    'from another folder' => ['/manager', '../core/command.php'],
    'by its full path' => ['', '{site}/core/command.php'],
    'under the manager' => ['', '{site}/manager/command.php'],
]);

test('the path a command is started by is no part of the site URL', function (string $cwd, string $script) {
    expect(consoleUrls($cwd, $script))->toBe([
        'base' => '/',
        'site' => 'http://localhost/',
        'manager' => 'http://localhost/manager/',
    ]);
})->with('ways to start a command');

test('a host list with a port gives the console a valid site URL', function (string $cwd, string $script) {
    $urls = consoleUrls($cwd, $script, ['EVO_SITE_HOSTNAMES' => 'site.test:8348']);

    expect($urls['site'])->toBe('http://site.test:8348/')
        // what artisan builds its request from
        ->and(\Illuminate\Http\Request::create($urls['site'])->getPort())->toBe(8348);
})->with('ways to start a command');

test('a site in a subfolder says so with its site URL or its base URL', function () {
    expect(consoleUrls('', 'core/command.php', ['EVO_SITE_URL' => 'https://site.test:8443/shop/']))->toBe([
        'base' => '/shop/',
        'site' => 'https://site.test:8443/shop/',
        'manager' => 'https://site.test:8443/shop/manager/',
    ])->and(consoleUrls('', 'core/command.php', ['EVO_BASE_URL' => '/shop/', 'EVO_SITE_HOSTNAMES' => 'site.test']))->toBe([
        'base' => '/shop/',
        'site' => 'http://site.test/shop/',
        'manager' => 'http://site.test/shop/manager/',
    ]);
});

test('a script that stands in for a web request keeps the URL it sets', function (array $server) {
    $urls = consoleUrls('', 'core/command.php', ['EVO_SITE_HOSTNAMES' => 'site.test:8348'], $server);

    expect($urls['base'])->toBe('/shop/')
        ->and($urls['site'])->toBe('http://site.test:8348/shop/');
})->with([
    'SCRIPT_NAME and PHP_SELF' => [['SCRIPT_NAME' => '/shop/index.php', 'PHP_SELF' => '/shop/index.php']],
    'SCRIPT_NAME alone' => [['SCRIPT_NAME' => '/shop/index.php']],
    'PHP_SELF alone' => [['PHP_SELF' => '/shop/index.php']],
    'SCRIPT_NAME and SCRIPT_FILENAME' => [['SCRIPT_NAME' => '/shop/index.php', 'SCRIPT_FILENAME' => '/var/www/shop/index.php']],
    'the manager of the site' => [['SCRIPT_NAME' => '/shop/manager/index.php']],
]);

test('a script that sets only the file it stands in for has no URL of its own', function () {
    expect(consoleUrls('', 'core/command.php', [], ['SCRIPT_FILENAME' => '/var/www/shop/index.php'])['site'])
        ->toBe('http://localhost/');
});

test('the console takes the site URL from EVO_SITE_URL in .env', function (string $cwd, string $script) {
    expect(consoleUrls($cwd, $script, [], [], ['EVO_SITE_URL' => 'https://site.test/shop']))->toBe([
        'base' => '/shop/',
        'site' => 'https://site.test/shop/',
        'manager' => 'https://site.test/shop/manager/',
    ]);
})->with('ways to start a command');

test('custom/define.php still wins over EVO_SITE_URL in .env', function () {
    expect(consoleUrls('', 'core/command.php', ['EVO_SITE_URL' => 'https://defined.test/'], [], ['EVO_SITE_URL' => 'https://env.test/'])['site'])
        ->toBe('https://defined.test/');
});

test('the console ignores an EVO_SITE_URL in .env that is no site URL', function (string $value) {
    expect(consoleUrls('', 'core/command.php', [], [], ['EVO_SITE_URL' => $value])['site'])->toBe('http://localhost/');
})->with(['', 'site.test', '/shop/', 'ftp://site.test/', 'https://user@evil.test/', 'https://site.test/?a=1', 'https://']);
