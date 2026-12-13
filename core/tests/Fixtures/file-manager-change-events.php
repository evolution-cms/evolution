<?php

/**
 * Runs a new folder, an unzip or an upload of the Files module in a clean process, as a manager in
 * document group 1, against a throwaway site and a SQLite file_groups table. The listener records,
 * when each event fires, the file_groups rows and the mode of the folder an event names.
 *
 * Options, base64 JSON as argv[1] or, served as a router (an upload), in FM_CHANGE_EVENTS:
 * {site, db, action, name, mode, file}
 * Prints JSON: {result, events: [{name, params, rows, mode}], rows}
 */

$options = json_decode(base64_decode($argv[1] ?? (string) getenv('FM_CHANGE_EVENTS')), true);
$site = $options['site'];

define('EVO_BASE_PATH', $site . '/');
define('EVO_MANAGER_PATH', $site . '/manager/');
define('EVO_CORE_PATH', $site . '/core/');
define('EVO_SITE_URL', 'http://example.test/');
define('IN_MANAGER_MODE', false);
define('IN_INSTALL_MODE', false);
define('EVO_API_MODE', false);

function fmChangeEventRows(): array
{
    return Illuminate\Database\Capsule\Manager::table('file_groups')->get()
        ->map(static fn ($row) => $row->file . ':' . $row->document_group)->sort()->values()->all();
}

final class FmChangeEventsStub
{
    public array $configGlobal = [];
    public array $events = [];

    public function getConfig($key, $default = null)
    {
        return ['filemanager_path' => EVO_BASE_PATH, 'use_udperms' => 1, 'upload_files' => 'txt,zip',
            'upload_images' => 'png', 'upload_media' => ''][$key] ?? $default;
    }

    public function hasPermission($permission)
    {
        return $permission === 'file_manager';
    }

    public function hasAnyPermissions(array $permissions)
    {
        return false;
    }

    public function invokeEvent($name, $params = [])
    {
        $site = rtrim(str_replace('\\', '/', EVO_BASE_PATH), '/');
        $relative = static fn ($value) => is_string($value) ? str_replace($site, 'SITE', str_replace('\\', '/', $value)) : $value;
        $folder = ($params['element'] ?? '') === 'dir' ? $params['filepath'] . '/' . $params['filename'] : null;
        $this->events[] = [
            'name' => $name,
            'params' => array_map(static fn ($value) => is_array($value) ? array_map($relative, $value) : $relative($value), $params),
            // what a backup or sync listener would find at this moment
            'rows' => fmChangeEventRows(),
            'mode' => $folder !== null && is_dir($folder) ? decoct(fileperms($folder) & 0777) : null,
        ];

        return false;
    }

    public function logEvent($id, $type, $message, $source)
    {
    }
}

$GLOBALS['evo'] = new FmChangeEventsStub();
function evo()
{
    return $GLOBALS['evo'];
}
function evolutionCMS()
{
    return $GLOBALS['evo'];
}
function logFileChange($type, $filename)
{
}

require dirname(__DIR__, 2) . '/vendor/autoload.php';
$_lang = [];
require dirname(__DIR__, 2) . '/lang/en/global.php';

$_SESSION = ['mgrRole' => 2, 'mgrDocgroups' => [1]];

$capsule = new Illuminate\Database\Capsule\Manager();
$capsule->addConnection(['driver' => 'sqlite', 'database' => $options['db'], 'prefix' => '']);
$capsule->setAsGlobal();
$capsule->bootEloquent();

require dirname(__DIR__, 2) . '/functions/actions/files.php';

$root = rtrim(str_replace('\\', '/', realpath($site)), '/');
$folder = 'assets/files/team';
$result = match ($options['action']) {
    'newfolder' => fileManagerNewFolder($root, "$root/$folder", $options['name'], octdec($options['mode'])),
    'unzip' => fileManagerUnzip($root, "$root/$folder", $folder, $options['file'], fileManagerProtectedPaths(), true),
    'upload' => fileupload(),
};

echo json_encode(['result' => trim(strip_tags($result)), 'events' => $GLOBALS['evo']->events, 'rows' => fmChangeEventRows()]);
