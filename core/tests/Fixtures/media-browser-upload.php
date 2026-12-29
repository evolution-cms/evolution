<?php

/**
 * Uploads one file through act_upload() of the media browser, built as a web request builds it.
 *
 * argv: site root, base64 JSON {db, groups, role, denied, dir, name, content, onConflict, approved, rename, write, rival, startAt}
 * (`denied`: permissions the manager lacks; `rename`: the name a plugin gives the upload,
 * `write`: {path: contents} a plugin stores before the upload is; null deletes,
 * `rival`: {path: contents} stored right after the browser found that path free,
 * `startAt`: the time at which simultaneous uploads go on together)
 * Prints JSON {response, events, rows, log, tmpLeft}
 */

[, $site, $payload] = $argv;
$options = json_decode(base64_decode($payload), true);
$mcpuk = dirname(__DIR__, 3) . '/manager/media/browser/mcpuk';

define('EVO_BASE_PATH', $site . '/');
define('EVO_BASE_URL', '/');
define('EVO_SITE_URL', 'http://example.test/');
define('EVO_MANAGER_PATH', $site . '/manager/');
define('EVO_CORE_PATH', $site . '/core/');
define('EVO_STORAGE_PATH', $site . '/core/storage/');
define('IN_MANAGER_MODE', true);
define('IN_INSTALL_MODE', false);
define('EVO_API_MODE', false);

class DocumentParser
{
    public array $configGlobal = [];
    public array $config = [
        'filemanager_path' => EVO_BASE_PATH,
        'rb_base_dir' => EVO_BASE_PATH . 'assets/',
        'rb_base_url' => 'assets/',
        'use_udperms' => 1,
        'upload_images' => 'png',
        'upload_files' => 'txt,php',
        'upload_media' => 'mp4',
        'upload_maxsize' => 1048576,
        'new_folder_permissions' => '0777',
        'new_file_permissions' => '0666',
        'thumbsDir' => '.thumbs',
        'thumbWidth' => 100,
        'thumbHeight' => 100,
        'jpegQuality' => 90,
    ];
    public array $log = [];
    public array $events = [];

    public function __construct(private array $options)
    {
    }

    public function getConfig($key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    public function hasPermission($permission)
    {
        return !in_array($permission, $this->options['denied'] ?? [], true);
    }

    public function invokeEvent($name, $params = [])
    {
        $this->events[] = $name . ':' . ($params['filename'] ?? $params['file']['name'] ?? '');
        if ($name === 'OnBeforeFileBrowserUpload' && isset($this->options['rename'])) {
            $params['file']['name'] = $this->options['rename'];
        }
        if ($name === 'OnBeforeFileBrowserUpload') {
            foreach ($this->options['write'] ?? [] as $path => $contents) {
                $contents === null ? unlink($path) : file_put_contents($path, $contents);
            }
            if (isset($this->options['startAt'])) {
                @time_sleep_until($this->options['startAt']);
            }
        }

        return [];
    }

    public function logEvent($id, $type, $message, $source)
    {
        $this->log[] = strip_tags($message);
    }

    public function toDateFormat($timestamp, $mode = '')
    {
        return date('Y-m-d H:i', (int) $timestamp);
    }
}

$GLOBALS['evo'] = new DocumentParser($options);
function config($key = null, $default = null)
{
    return $default;
}
function evo()
{
    return $GLOBALS['evo'];
}
function evolutionCMS()
{
    return evo();
}

require dirname(__DIR__, 2) . '/vendor/autoload.php';
spl_autoload_register(static function ($class) use ($mcpuk) {
    foreach (["core/$class.php", "core/types/$class.php", "lib/helper_$class.php", "lib/class_$class.php"] as $file) {
        if (is_file("$mcpuk/$file")) {
            require "$mcpuk/$file";

            return;
        }
    }
});

$capsule = new Illuminate\Database\Capsule\Manager();
$capsule->addConnection(['driver' => 'sqlite', 'database' => $options['db'], 'prefix' => '']);
$capsule->setAsGlobal();
$capsule->bootEloquent();
// normalizeFilename() asks both whether names are transliterated: here they are not
$capsule->getConnection()->statement('CREATE TABLE IF NOT EXISTS system_settings (setting_name TEXT, setting_value TEXT)');
$capsule->getConnection()->statement('CREATE TABLE IF NOT EXISTS site_plugins (id INTEGER PRIMARY KEY, name TEXT, disabled INTEGER, properties TEXT)');

$tmp = tempnam(sys_get_temp_dir(), 'evo-up-');
file_put_contents($tmp, $options['content']);

$_SERVER = array_merge($_SERVER, [
    'DOCUMENT_ROOT' => $site,
    'SCRIPT_NAME' => '/manager/media/browser/mcpuk/browse.php',
    'PHP_SELF' => '/manager/media/browser/mcpuk/browse.php',
    'SCRIPT_FILENAME' => $mcpuk . '/browse.php',
    'HTTP_HOST' => 'example.test',
    'REQUEST_METHOD' => 'POST',
]);
$_GET = ['type' => 'files', 'act' => 'upload'];
$_POST = ['dir' => $options['dir']];
if (isset($options['onConflict'])) {
    $_POST['on_conflict'] = $options['onConflict'];
}
if (isset($options['approved'])) {
    $_POST['approved'] = $options['approved'];
}
$_FILES = ['file' => ['name' => $options['name'], 'tmp_name' => $tmp, 'error' => 0, 'size' => strlen($options['content'])]];
$_COOKIE = [];
$_SESSION = ['mgrRole' => $options['role'] ?? 2, 'mgrDocgroups' => $options['groups'] ?? []];
chdir($mcpuk);

class RivalBrowser extends browser
{
    public array $rival = [];

    protected function isNewUploadTarget($target)
    {
        $free = parent::isNewUploadTarget($target);
        $path = str_replace('/./', '/', $target);
        if ($free && isset($this->rival[$path])) {
            file_put_contents($path, $this->rival[$path]);
        }

        return $free;
    }
}

$browser = new RivalBrowser(evo());
$browser->rival = $options['rival'] ?? [];
evo()->events = []; // without the constructor's OnFileBrowserInit
// what action() sets before it calls the method
(new ReflectionProperty(browser::class, 'action'))->setValue($browser, 'upload');
$response = json_decode((new ReflectionMethod(browser::class, 'act_upload'))->invoke($browser), true);
$rows = $capsule->getConnection()->table('file_groups')->orderBy('id')->get()
    ->map(static fn ($row) => $row->file . ':' . $row->document_group)->all();
$capsule->getConnection()->disconnect();
clearstatcache();
$tmpLeft = is_file($tmp);
@unlink($tmp);

echo json_encode([
    'response' => $response,
    'events' => evo()->events,
    'rows' => $rows,
    'log' => evo()->log,
    'tmpLeft' => $tmpLeft,
]);
