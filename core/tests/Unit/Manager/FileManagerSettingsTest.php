<?php

use EvolutionCMS\Support\FileManagerThumbnail;

require_once dirname(__DIR__, 3) . '/functions/actions/files.php';

it('filters hidden names only when requested, never listing dot entries', function () {
    foreach (['.', '..'] as $name) {
        expect(fileManagerEntryVisible($name, true))->toBeFalse();
    }
    foreach (['.env', '.hidden', '.folder'] as $name) {
        expect(fileManagerEntryVisible($name, false))->toBeFalse()
            ->and(fileManagerEntryVisible($name, true))->toBeTrue();
    }
    expect(fileManagerEntryVisible('photo.jpg', false))->toBeTrue();
});

it('honors extension rename policy, with case-insensitive extensions and unchanged names without extensions', function () {
    expect(fileManagerExtensionRenameAllowed('a.JPG', 'b.jpg', true))->toBeTrue()
        ->and(fileManagerExtensionRenameAllowed('a.jpg', 'b.png', true))->toBeFalse()
        ->and(fileManagerExtensionRenameAllowed('a.jpg', 'b.png', false))->toBeTrue()
        ->and(fileManagerExtensionRenameAllowed('a.jpg', 'b', true))->toBeFalse()
        ->and(fileManagerExtensionRenameAllowed('a', 'b', true))->toBeTrue()
        ->and(fileManagerExtensionRenameAllowed('folder.with.dot/a', 'b.jpg', true))->toBeFalse();
});

it('enforces extension policy after a rename listener and before the existing allowlist', function () {
    $source = file_get_contents(dirname(__DIR__, 4) . '/manager/actions/files.dynamic.php');
    $rename = substr($source, strpos($source, "if (get_by_key(\$_REQUEST, 'mode') == 'renameFile')"));
    expect(strpos($rename, "fileManagerAskBefore('OnBeforeFileBrowserRename'"))
        ->toBeLessThan(strpos($rename, 'fileManagerExtensionRenameAllowed('))
        ->and(strpos($rename, 'fileManagerExtensionRenameAllowed('))
        ->toBeLessThan(strpos($rename, '!checkExtension($newFilename)'));
});

it('serves private previews without rotating the action token and rechecks access', function () {
    $action = file_get_contents(dirname(__DIR__, 4) . '/manager/actions/files.dynamic.php');
    $helpers = file_get_contents(dirname(__DIR__, 3) . '/functions/actions/files.php');
    $mode = strpos($action, "get_by_key(\$_REQUEST, 'mode') === 'thumbnail'");
    expect(strpos($action, "hasPermission('file_manager')"))->toBeLessThan($mode)
        ->and($mode)->toBeLessThan(strpos($action, 'checkToken()'))
        ->and($action)->toContain("header('Cache-Control: private, no-store')")
        ->and($helpers)->toContain('fileManagerResolvePath($root, $relative)')
        ->and($helpers)->toContain("fileManagerIsAccessible(\$resolved['relative'])")
        ->and($helpers)->toContain("fileManagerPathIsProtected(\$resolved['path'], fileManagerProtectedPaths())");
});

beforeEach(function () {
    $this->dir = sys_get_temp_dir() . '/evo-files-settings-' . bin2hex(random_bytes(8));
    mkdir($this->dir, 0700);
});

afterEach(function () {
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($this->dir);
});

it('creates a proportionate JPEG thumbnail without changing the original, and uses a private cache', function () {
    if (!extension_loaded('gd')) {
        $this->markTestSkipped('GD unavailable.');
    }
    $path = $this->dir . '/original.png';
    $image = imagecreatetruecolor(400, 300);
    imagefill($image, 0, 0, imagecolorallocate($image, 80, 100, 220));
    imagepng($image, $path);
    $before = hash_file('sha256', $path);
    expect(FileManagerThumbnail::get($path, $this->dir, '.thumbs', 100, 100, 75, false))->toBeNull();
    $preview = FileManagerThumbnail::get($path, $this->dir, '.thumbs', 100, 100, 75, true);
    expect($preview)->not->toBeNull()
        ->and(array_slice(getimagesizefromstring($preview), 0, 3))->toBe([100, 75, IMAGETYPE_JPEG])
        ->and(hash_file('sha256', $path))->toBe($before)
        ->and(FileManagerThumbnail::get($path, $this->dir, '.thumbs', 100, 100, 75, false))->toBe($preview)
        ->and(glob($this->dir . '/file-manager-thumbnails/.thumbs/*.jpg'))->toHaveCount(1);
    expect(FileManagerThumbnail::get($path, $this->dir, '.thumbs', 80, 80, 75, false))->toBeNull()
        ->and(FileManagerThumbnail::get($path, $this->dir, 'different', 100, 100, 75, false))->toBeNull();
    imagefill($image, 0, 0, imagecolorallocate($image, 220, 100, 80));
    imagepng($image, $path);
    expect(FileManagerThumbnail::get($path, $this->dir, '.thumbs', 100, 100, 75, false))->toBeNull();
    $replacementHash = hash_file('sha256', $path);
    expect(FileManagerThumbnail::get($path, $this->dir, '.thumbs', 100, 100, 75, true))->not->toBe($preview)
        ->and(hash_file('sha256', $path))->toBe($replacementHash);
});

it('does not enlarge small images, write non-images, or accept an unsafe cache directory', function () {
    if (!extension_loaded('gd')) {
        $this->markTestSkipped('GD unavailable.');
    }
    $path = $this->dir . '/small.png';
    imagepng(imagecreatetruecolor(10, 15), $path);
    $preview = FileManagerThumbnail::get($path, $this->dir, 'preview', 150, 150, 70, true);
    expect(array_slice(getimagesizefromstring($preview), 0, 2))->toBe([10, 15])
        ->and(FileManagerThumbnail::get($path, $this->dir, '../outside', 150, 150, 70, true))->toBeNull()
        ->and(FileManagerThumbnail::get($path, $this->dir, 'CON', 150, 150, 70, true))->toBeNull()
        ->and(FileManagerThumbnail::get($path, $this->dir, 'preview', 0, 150, 70, true))->toBeNull();
    file_put_contents($this->dir . '/fake.jpg', 'not an image');
    expect(FileManagerThumbnail::get($this->dir . '/fake.jpg', $this->dir, 'preview', 100, 100, 70, true))->toBeNull();
});

it('refuses a link in the preview cache path', function () {
    if (!extension_loaded('gd') || !function_exists('symlink') || PHP_OS_FAMILY === 'Windows') {
        $this->markTestSkipped('GD and symlinks required.');
    }
    $path = $this->dir . '/small.png';
    imagepng(imagecreatetruecolor(10, 15), $path);
    mkdir($this->dir . '/outside');
    symlink($this->dir . '/outside', $this->dir . '/file-manager-thumbnails');
    expect(FileManagerThumbnail::get($path, $this->dir, '.thumbs', 100, 100, 70, true))->toBeNull()
        ->and(scandir($this->dir . '/outside'))->toBe(['.', '..']);
});

it('keeps the actual uploaded bytes and serves only the derivative through the manager action', function () {
    if (!extension_loaded('gd') || !function_exists('proc_open') || !function_exists('stream_socket_server')) {
        $this->markTestSkipped('GD, processes and local HTTP sockets required.');
    }
    $site = $this->dir . '/site';
    mkdir($site . '/assets/files', 0700, true);
    mkdir($site . '/core/storage/cache', 0700, true);
    mkdir($site . '/manager', 0700, true);
    $original = $this->dir . '/original.jpg';
    $image = imagecreatetruecolor(400, 300);
    imagefill($image, 0, 0, imagecolorallocate($image, 60, 90, 150));
    imagejpeg($image, $original, 95);
    $repo = dirname(__DIR__, 4);
    $router = $this->dir . '/router.php';
    $code = '<?php $site = ' . var_export($site, true) . '; $repo = ' . var_export($repo, true) . ';';
    $code .= <<<'ROUTER'

        define('IN_MANAGER_MODE', true);
        define('EVO_BASE_PATH', $site . '/');
        define('EVO_CORE_PATH', $site . '/core/');
        define('EVO_MANAGER_PATH', $site . '/manager/');
        define('EVO_SITE_URL', 'http://example.test/');
        require $repo . '/core/vendor/autoload.php';
        class FmSettingsStub {
            public array $configGlobal = ['filemanager_path' => EVO_BASE_PATH];
            public function getConfig($key, $default = null) {
                return ['filemanager_path' => EVO_BASE_PATH, 'use_udperms' => 0, 'upload_images' => 'jpg,png',
                    'upload_files' => 'txt', 'upload_media' => '', 'clean_uploaded_filename' => 0,
                    'thumbsDir' => '.thumbs', 'thumbWidth' => 160, 'thumbHeight' => 120, 'jpegQuality' => 80,
                    'noThumbnailsRecreation' => 1, 'maxImageWidth' => 100, 'maxImageHeight' => 100, 'clientResize' => 1][$key] ?? $default;
            }
            public function hasPermission($p) { return $p === 'file_manager' && !isset($_GET['deny']); }
            public function invokeEvent($name, $params = []) {
                file_put_contents(EVO_BASE_PATH . 'events.log', $name . "\n", FILE_APPEND);
                return [];
            }
            public function logEvent(...$args) {}
            public function webAlertAndQuit($message) { http_response_code(403); exit($message); }
        }
        function evolutionCMS() { static $evo; return $evo ??= new FmSettingsStub(); }
        function evo() { return evolutionCMS(); }
        function get_by_key($array, $key, $default = null) { return $array[$key] ?? $default; }
        function niceSize($size) { return (string) $size; }
        function logFileChange($type, $path) {}
        $_lang = []; require $repo . '/core/lang/en/global.php';
        require $repo . '/core/functions/actions/files.php';
        if (isset($_GET['mode']) && $_GET['mode'] === 'thumbnail') {
            $_SESSION['token'] = 'unchanged';
            register_shutdown_function(static function () { file_put_contents(EVO_BASE_PATH . 'token.log', $_SESSION['token'] ?? ''); });
            require $repo . '/manager/actions/files.dynamic.php';
        } else { echo fileupload(); }
        ROUTER;
    file_put_contents($router, $code);
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    if ($socket === false) {
        $this->markTestSkipped('Local socket unavailable.');
    }
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $server = new Symfony\Component\Process\Process([PHP_BINARY, '-S', $address, $router], $this->dir);
    $server->start();
    try {
        for ($i = 0; $i < 100; $i++) {
            $connection = @fsockopen('127.0.0.1', (int) substr(strrchr($address, ':'), 1), $errno, $error, 0.1);
            if ($connection !== false) {
                fclose($connection);
                break;
            }
            usleep(50000);
        }
        $boundary = 'evo-fixture-' . bin2hex(random_bytes(8));
        $body = "--$boundary\r\nContent-Disposition: form-data; name=\"path\"\r\n\r\nassets/files\r\n"
            . "--$boundary\r\nContent-Disposition: form-data; name=\"userfile[]\"; filename=\"original.jpg\"\r\n"
            . "Content-Type: image/jpeg\r\n\r\n" . file_get_contents($original) . "\r\n--$boundary--\r\n";
        $report = file_get_contents('http://' . $address . '/', false, stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: multipart/form-data; boundary=$boundary\r\n", 'content' => $body,
        ]]));
        expect($report)->toContain('data-uploaded="1"')->toContain('mode=thumbnail')
            ->and(hash_file('sha256', $site . '/assets/files/original.jpg'))->toBe(hash_file('sha256', $original))
            ->and(file($site . '/events.log', FILE_IGNORE_NEW_LINES))->toBe(['OnBeforeFileBrowserUpload', 'OnFileManagerUpload', 'OnFileBrowserUpload']);
        $url = 'http://' . $address . '/?a=31&mode=thumbnail&path=';
        $preview = file_get_contents($url . rawurlencode('assets/files/original.jpg'));
        expect(array_slice(getimagesizefromstring($preview), 0, 3))->toBe([160, 120, IMAGETYPE_JPEG])
            ->and(file_get_contents($site . '/token.log'))->toBe('unchanged');
        copy($original, $site . '/assets/files/not-uploaded.jpg');
        $context = stream_context_create(['http' => ['ignore_errors' => true]]);
        // Read the HTTP status from stream metadata; $http_response_header is deprecated in PHP 8.5.
        $status = static function (string $request) use ($context): string {
            $stream = fopen($request, 'rb', false, $context);
            if ($stream === false) {
                return '';
            }
            try {
                return (string) (stream_get_meta_data($stream)['wrapper_data'][0] ?? '');
            } finally {
                fclose($stream);
            }
        };
        expect($status($url . rawurlencode('assets/files/not-uploaded.jpg')))->toContain('404');
        expect($status($url . rawurlencode('assets/files/original.jpg') . '&deny=1'))->toContain('403');
    } finally {
        $server->stop(0);
    }
});
