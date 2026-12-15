<?php

/**
 * Serves the Files module's upload (fileupload()) as a router, as a manager in document group 1,
 * against a throwaway site and a SQLite file_groups table. The listener records the file_groups rows
 * at the moment each event fires.
 *
 * Options, base64 JSON in FM_UPLOAD_EVENTS: {site, db}
 * Prints JSON: {result, events: [{name, params, rows}], rows}
 */

$options = json_decode(base64_decode((string) getenv('FM_UPLOAD_EVENTS')), true);
$site = $options['site'];

define('EVO_BASE_PATH', $site . '/');
define('EVO_MANAGER_PATH', $site . '/manager/');
define('EVO_CORE_PATH', $site . '/core/');
define('EVO_SITE_URL', 'http://example.test/');
define('IN_MANAGER_MODE', false);
define('IN_INSTALL_MODE', false);
define('EVO_API_MODE', false);

function fmUploadEventRows(): array
{
    return Illuminate\Database\Capsule\Manager::table('file_groups')->get()
        ->map(static fn ($row) => $row->file . ':' . $row->document_group)->sort()->values()->all();
}

final class FmUploadEventsStub
{
    public array $configGlobal = [];
    public array $events = [];

    public function getConfig($key, $default = null)
    {
        return ['filemanager_path' => EVO_BASE_PATH, 'use_udperms' => 1, 'upload_files' => 'txt',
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
        $this->events[] = [
            'name' => $name,
            'params' => array_map(static fn ($value) => is_string($value)
                ? str_replace($site, 'SITE', str_replace('\\', '/', $value)) : $value, array_diff_key($params, ['file' => 1])),
            // what a backup or sync listener would find at this moment
            'rows' => fmUploadEventRows(),
        ];

        return false;
    }

    public function logEvent($id, $type, $message, $source)
    {
    }
}

$GLOBALS['evo'] = new FmUploadEventsStub();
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

$result = fileupload();

echo json_encode(['result' => trim(strip_tags($result)), 'events' => $GLOBALS['evo']->events, 'rows' => fmUploadEventRows()]);
