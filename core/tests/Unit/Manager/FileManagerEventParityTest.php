<?php

/**
 * The classic file manager fires the file browser's events for the same changes (delete, rename,
 * copy, upload), with the same parameters, and the file browser fires the classic manager's
 * upload event: a plugin listening to one set sees what both managers do. A before-event answer
 * refuses the change, as it does in the file browser.
 */

/**
 * Runs one file manager function in a clean PHP process against $site. The stub core prints every
 * event as EVT[name|json] and answers "NO" to the events named in $refuse.
 */
function runFileManagerEvents(string $site, string $call, array $request, array $refuse = [], array $permissions = []): string
{
    $core = dirname(__DIR__, 3);
    $script = '<?php'
        . ' define("EVO_BASE_PATH", ' . var_export($site . '/', true) . ');'
        . ' define("EVO_MANAGER_PATH", ' . var_export($site . '/manager/', true) . ');'
        . ' define("EVO_CORE_PATH", ' . var_export($site . '/core/', true) . ');'
        . ' define("EVO_SITE_URL", "http://example.test/");'
        . ' require ' . var_export($core . '/vendor/autoload.php', true) . ';'
        . ' final class FmEventStub {'
        . '   public function __construct(private array $permissions, private array $refuse) {}'
        . '   public function getConfig($key, $default = null) {'
        . '     return ["filemanager_path" => EVO_BASE_PATH, "use_udperms" => 0, "upload_files" => "txt"][$key] ?? $default;'
        . '   }'
        . '   public function hasPermission($permission) { return in_array($permission, $this->permissions, true); }'
        . '   public function invokeEvent($name, $params = []) {'
        . '     $site = rtrim(str_replace("\\\\", "/", EVO_BASE_PATH), "/");'
        . '     $shown = array_map(static fn ($v) => is_string($v) ? str_replace($site, "SITE", str_replace("\\\\", "/", $v)) : $v, $params);'
        . '     echo "EVT[" . $name . "|" . json_encode($shown, JSON_UNESCAPED_SLASHES) . "]";'
        . '     return in_array($name, $this->refuse, true) ? ["NO"] : false;'
        . '   }'
        . '   public function logEvent($id, $type, $message, $source) {}'
        . ' }'
        . ' $GLOBALS["fmStub"] = new FmEventStub(' . var_export(array_merge(['file_manager'], $permissions), true) . ', ' . var_export($refuse, true) . ');'
        . ' function evolutionCMS() { return $GLOBALS["fmStub"]; }'
        . ' function logFileChange($type, $filename) {}'
        . ' function fileManagerAclKey($relativePath) { return null; }'
        . ' $_lang = ["files_access_denied" => "ACCESS_DENIED", "deleting_file" => "Deleting %s: ", "file_deleted" => "DELETED",'
        . '   "file_not_deleted" => "NOT_DELETED", "file_folder_deleted" => "FOLDER_DELETED", "file_folder_not_deleted" => "FOLDER_NOT_DELETED"];'
        . ' $_POST = ' . var_export($request, true) . '; $_REQUEST = $_POST;'
        . ' require ' . var_export($core . '/functions/actions/files.php', true) . ';'
        . ' echo strip_tags(' . $call . ');';

    $tmp = tempnam(sys_get_temp_dir(), 'evo-fm-evt-');
    file_put_contents($tmp, $script);
    try {
        return evoRunPhp($tmp);
    } finally {
        unlink($tmp);
    }
}

/** The events a run printed, as [name, params]. */
function fileManagerEventsOf(string $output): array
{
    preg_match_all('/EVT\[(\w+)\|(.*?)\]/', $output, $matches, PREG_SET_ORDER);

    return array_map(static fn ($m) => [$m[1], json_decode($m[2], true)], $matches);
}

beforeEach(function () {
    $base = str_replace('\\', '/', sys_get_temp_dir()) . '/evo-fm-events-' . bin2hex(random_bytes(6));
    mkdir($base . '/site/assets/files/old', 0777, true);
    mkdir($base . '/site/assets/plugins/demo', 0777, true);
    $base = str_replace('\\', '/', realpath($base));
    file_put_contents($base . '/site/assets/files/a.txt', 'a');
    file_put_contents($base . '/site/assets/files/old/b.txt', 'b');
    file_put_contents($base . '/site/assets/plugins/demo/plugin.php', 'p');
    $this->base = $base;
    $this->site = $base . '/site';
});

afterEach(function () {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($this->base, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($this->base);
});

it('fires the file browser\'s delete events around a file delete, with its parameters', function () {
    $output = runFileManagerEvents($this->site, 'delete_file()', ['path' => 'assets/files/a.txt']);
    $params = ['element' => 'file', 'filename' => 'a.txt', 'filepath' => 'SITE/assets/files'];

    expect(fileManagerEventsOf($output))->toBe([['OnBeforeFileBrowserDelete', $params], ['OnFileBrowserDelete', $params]])
        ->and($output)->toContain('DELETED')
        ->and(is_file($this->site . '/assets/files/a.txt'))->toBeFalse();
});

it('keeps the file when a plugin answers the before-event, shows the answer and fires nothing after', function () {
    $output = runFileManagerEvents($this->site, 'delete_file()', ['path' => 'assets/files/a.txt'], ['OnBeforeFileBrowserDelete']);

    expect(array_column(fileManagerEventsOf($output), 0))->toBe(['OnBeforeFileBrowserDelete'])
        ->and($output)->toContain('NO')
        ->and($output)->not->toContain('DELETED')
        ->and(is_file($this->site . '/assets/files/a.txt'))->toBeTrue();
});

it('asks no plugin about a delete the manager refuses anyway', function () {
    $output = runFileManagerEvents($this->site, 'delete_file()', ['path' => 'assets/plugins/demo/plugin.php']);

    expect(fileManagerEventsOf($output))->toBe([])
        ->and($output)->toContain('ACCESS_DENIED')
        ->and(is_file($this->site . '/assets/plugins/demo/plugin.php'))->toBeTrue();
});

it('fires the delete events for a folder as the file browser does, element dir', function () {
    $output = runFileManagerEvents($this->site, 'fileManagerDeleteFolder(EVO_BASE_PATH, "assets/files/old", [], [])', []);
    $params = ['element' => 'dir', 'filepath' => 'SITE/assets/files/old'];

    expect(fileManagerEventsOf($output))->toBe([['OnBeforeFileBrowserDelete', $params], ['OnFileBrowserDelete', $params]])
        ->and($output)->toContain('FOLDER_DELETED')
        ->and(is_dir($this->site . '/assets/files/old'))->toBeFalse();
});

it('keeps a folder a plugin refuses to let go', function () {
    $output = runFileManagerEvents($this->site, 'fileManagerDeleteFolder(EVO_BASE_PATH, "assets/files/old", [], [])', [], ['OnBeforeFileBrowserDelete']);

    expect(array_column(fileManagerEventsOf($output), 0))->toBe(['OnBeforeFileBrowserDelete'])
        ->and(is_file($this->site . '/assets/files/old/b.txt'))->toBeTrue();
});

it('fires each entry\'s events in a selection delete', function () {
    $output = runFileManagerEvents($this->site, 'fileManagerDeleteEntries(EVO_BASE_PATH, EVO_BASE_PATH . "assets/files", "assets/files", ["a.txt", "old"], [], [])', []);

    expect(array_column(fileManagerEventsOf($output), 0))->toBe(['OnBeforeFileBrowserDelete', 'OnFileBrowserDelete', 'OnBeforeFileBrowserDelete', 'OnFileBrowserDelete'])
        ->and(array_column(array_column(fileManagerEventsOf($output), 1), 'element'))->toBe(['file', 'file', 'dir', 'dir']);
});

it('asks before a rename or a copy, and checks a name a plugin changed like a typed one', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 4) . '/manager/actions/files.dynamic.php');

    foreach (['renameFile', 'renameFolder', 'duplicate', 'copyFolder'] as $mode) {
        $start = strpos($source, "get_by_key(\$_REQUEST, 'mode') == '$mode'");
        $block = substr($source, $start, strpos($source, "get_by_key(\$_REQUEST, 'mode') ==", $start + 10) - $start);
        $ask = $mode === 'renameFile' || $mode === 'renameFolder' ? 'OnBeforeFileBrowserRename' : 'OnBeforeFileBrowserCopy';
        $done = substr($ask, 0, 2) . substr($ask, 8);

        expect($start)->not->toBeFalse()
            ->and($block)->toContain("fileManagerAskBefore('$ask'")
            ->and($block)->toContain("invokeEvent('$done'");

        // the name checks run on what the plugin left
        if ($mode === 'renameFile') {
            expect(strpos($block, "fileManagerAskBefore('$ask'"))->toBeLessThan(strpos($block, 'checkExtension($newFilename)'))
                ->and($block)->toContain("'newname'  => &\$newFilename");
        }
        if ($mode === 'renameFolder') {
            expect(strpos($block, "fileManagerAskBefore('$ask'"))->toBeLessThan(strpos($block, 'fileManagerRefuseReservedName($newDirname)'))
                ->and($block)->toContain("'newname'  => &\$newDirname");
        }
    }
});

it('fires both upload events in both managers, the before-event ahead of the extension check', function () {
    $helpers = (string) file_get_contents(dirname(__DIR__, 3) . '/functions/actions/files.php');
    $upload = substr($helpers, strpos($helpers, 'function fileupload'));
    $browser = (string) file_get_contents(dirname(__DIR__, 4) . '/manager/media/browser/mcpuk/core/browser.php');

    expect(strpos($upload, "fileManagerAskBefore('OnBeforeFileBrowserUpload'"))->toBeLessThan(strpos($upload, 'checkExtension($userfile'))
        ->and($upload)->toContain("invokeEvent('OnFileManagerUpload'")
        ->and($upload)->toContain("invokeEvent('OnFileBrowserUpload'")
        // a listener may rename the upload, never swap the uploaded file
        ->and($upload)->toContain("\$userfile['tmp_name'] = \$userfilename;")
        ->and($browser)->toContain("invokeEvent('OnFileBrowserUpload', \$uploadEvent)")
        ->and($browser)->toContain("invokeEvent('OnFileManagerUpload', \$uploadEvent)");
});

it('names a renamed or deleted folder in the file browser\'s after-event, not false', function () {
    $browser = (string) file_get_contents(dirname(__DIR__, 4) . '/manager/media/browser/mcpuk/core/browser.php');

    foreach (['act_renameDir', 'act_deleteDir'] as $action) {
        $start = strpos($browser, "function $action(");
        $body = substr($browser, $start, strpos($browser, 'protected function', $start + 20) - $start);

        // realpath() of a path that is gone is false, so it is taken before the change
        expect($body)->toContain('$dirPath = realpath($dir);')
            ->and(substr_count($body, "'filepath' => \$dirPath"))->toBe(2)
            ->and($body)->not->toContain("'filepath' => realpath(\$dir)");
    }
});
