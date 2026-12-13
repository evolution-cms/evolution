<?php

/**
 * The Files module fires an after-event only once the change is complete: a new folder has its
 * permissions, files an archive or an upload created carry the folder's groups. A listener (a backup,
 * a sync) reads the same state the manager leaves. Run against a SQLite file_groups table.
 */

function runFileChangeEvents(string $site, string $db, array $options): array
{
    $output = evoRunPhp(
        dirname(__DIR__, 2) . '/Fixtures/file-manager-change-events.php',
        [base64_encode(json_encode($options + ['site' => $site, 'db' => $db]))]
    );
    $decoded = json_decode($output, true);
    expect($decoded)->toBeArray($output);

    return $decoded;
}

function fileChangeEventsZip(string $path, array $entries): string
{
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($entries as $name => $content) {
        $content === null ? $zip->addEmptyDir($name) : $zip->addFromString($name, $content);
    }
    $zip->close();

    return basename($path);
}

beforeEach(function () {
    $base = str_replace('\\', '/', sys_get_temp_dir()) . '/evo-fm-change-' . bin2hex(random_bytes(6));
    foreach (['site/assets/files/team/old', 'site/assets/plugins/demo', 'site/manager', 'site/core'] as $dir) {
        mkdir("$base/$dir", 0777, true);
    }
    $base = str_replace('\\', '/', realpath($base));
    file_put_contents("$base/site/assets/files/team/kept.txt", 'old');

    $db = "$base/groups.sqlite";
    $pdo = new PDO('sqlite:' . $db);
    $pdo->exec('CREATE TABLE file_groups (id INTEGER PRIMARY KEY AUTOINCREMENT, document_group INTEGER NOT NULL, file VARCHAR(255) NOT NULL, UNIQUE (document_group, file))');
    $pdo->exec("INSERT INTO file_groups (document_group, file) VALUES (1, 'assets/files/team')");
    $pdo = null;

    $this->base = $base;
    $this->site = "$base/site";
    $this->team = "$base/site/assets/files/team";
    $this->db = $db;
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

it('fires the new folder event once the folder has its permissions', function () {
    $run = runFileChangeEvents($this->site, $this->db, ['action' => 'newfolder', 'name' => 'fresh', 'mode' => '0750']);
    $params = ['element' => 'dir', 'filepath' => 'SITE/assets/files/team', 'filename' => 'fresh'];
    $final = decoct(fileperms("$this->team/fresh") & 0777);

    expect(array_column($run['events'], 'name'))->toBe(['OnBeforeFileBrowserNewFolder', 'OnFileBrowserNewFolder'])
        ->and(array_column($run['events'], 'params'))->toBe([$params, $params])
        // asked before the folder exists, told once it is as the manager leaves it
        ->and($run['events'][0]['mode'])->toBeNull()
        ->and($run['events'][1]['mode'])->toBe($final)
        ->and($run['result'])->toBe('Directory created successfully!');
    if (DIRECTORY_SEPARATOR === '/') {
        // Windows has no folder permissions to set
        expect($final)->toBe('750');
    }
});

it('asks no plugin about a folder whose name is taken', function () {
    $run = runFileChangeEvents($this->site, $this->db, ['action' => 'newfolder', 'name' => 'old', 'mode' => '0750']);

    expect($run['events'])->toBe([]);
});

it('fires the unzip event once the files it created carry the folder\'s groups', function () {
    $file = fileChangeEventsZip("$this->team/bundle.zip", ['kept.txt' => 'replaced', 'css/main.txt' => 'new', 'empty/' => null]);
    $run = runFileChangeEvents($this->site, $this->db, ['action' => 'unzip', 'file' => $file]);
    $after = $run['events'][1];

    expect(array_column($run['events'], 'name'))->toBe(['OnBeforeFileBrowserUnzip', 'OnFileBrowserUnzip'])
        ->and($after['params'])->toBe([
            'filepath' => 'SITE/assets/files/team',
            'filename' => 'bundle.zip',
            // a replaced file too: a CDN still serves the old one
            'files' => ['SITE/assets/files/team/kept.txt', 'SITE/assets/files/team/css/main.txt'],
            'folders' => ['SITE/assets/files/team/css', 'SITE/assets/files/team/empty'],
        ])
        // the new file has the folder's group when the listener looks; the replaced one keeps its own
        ->and($after['rows'])->toBe(['assets/files/team/css/main.txt:1', 'assets/files/team:1'])
        ->and($after['rows'])->toBe($run['rows'])
        ->and(file_get_contents("$this->team/kept.txt"))->toBe('replaced');
});

it('fires the unzip event for an archive that only creates folders, with no files', function () {
    $file = fileChangeEventsZip("$this->team/dirs.zip", ['a/b/' => null, 'old/' => null]);
    $run = runFileChangeEvents($this->site, $this->db, ['action' => 'unzip', 'file' => $file]);

    expect(array_column($run['events'], 'name'))->toBe(['OnBeforeFileBrowserUnzip', 'OnFileBrowserUnzip'])
        ->and($run['events'][1]['params']['files'])->toBe([])
        // the parent a recursive mkdir made too, not the folder that was there
        ->and($run['events'][1]['params']['folders'])->toBe(['SITE/assets/files/team/a', 'SITE/assets/files/team/a/b'])
        ->and(is_dir("$this->team/a/b"))->toBeTrue();
});

it('fires no unzip event when the archive changes nothing', function () {
    $existing = fileChangeEventsZip("$this->team/existing.zip", ['old/' => null]);
    // a climbing entry and a name the upload form refuses
    $refused = fileChangeEventsZip("$this->team/refused.zip", ['../escape.txt' => 'x', 'shell.php' => '<?php']);

    foreach ([$existing, $refused] as $file) {
        $run = runFileChangeEvents($this->site, $this->db, ['action' => 'unzip', 'file' => $file]);

        expect(array_column($run['events'], 'name'))->toBe(['OnBeforeFileBrowserUnzip'], $file)
            ->and($run['result'])->toBe('Unzip was successful!');
    }
    expect(is_file($this->site . '/assets/files/escape.txt'))->toBeFalse()
        ->and(is_file("$this->team/shell.php"))->toBeFalse();
});

it('fires each upload\'s events once that file carries the folder\'s groups, file by file', function () {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $options = base64_encode(json_encode(['site' => $this->site, 'db' => $this->db, 'action' => 'upload']));
    $server = new Symfony\Component\Process\Process(
        [PHP_BINARY, '-d', 'opcache.enable=0', '-S', $address, dirname(__DIR__, 2) . '/Fixtures/file-manager-change-events.php'],
        $this->base,
        ['FM_CHANGE_EVENTS' => $options]
    );
    $server->start();
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $connection = @fsockopen('127.0.0.1', (int) substr(strrchr($address, ':'), 1), $code, $message, 0.1);
        if ($connection !== false) {
            fclose($connection);
            break;
        }
        usleep(50000);
    }
    $boundary = 'evo' . bin2hex(random_bytes(8));
    $body = "--$boundary\r\nContent-Disposition: form-data; name=\"path\"\r\n\r\nassets/files/team\r\n"
        . "--$boundary\r\nContent-Disposition: form-data; name=\"userfile[]\"; filename=\"notes.txt\"\r\nContent-Type: text/plain\r\n\r\nnotes\r\n"
        . "--$boundary\r\nContent-Disposition: form-data; name=\"userfile[]\"; filename=\"more.txt\"\r\nContent-Type: text/plain\r\n\r\nmore\r\n"
        . "--$boundary--\r\n";
    try {
        $output = (string) @file_get_contents("http://$address/", false, stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: multipart/form-data; boundary=$boundary\r\n",
            'content' => $body,
            'ignore_errors' => true,
        ]]));
    } finally {
        $server->stop(0);
    }
    $run = json_decode($output, true);
    expect($run)->toBeArray($output);
    $first = ['assets/files/team/notes.txt:1', 'assets/files/team:1'];
    $both = ['assets/files/team/more.txt:1', 'assets/files/team/notes.txt:1', 'assets/files/team:1'];
    $upload = ['OnBeforeFileBrowserUpload', 'OnFileManagerUpload', 'OnFileBrowserUpload'];

    // each file is told about before the next one is stored, as before
    expect(array_column($run['events'], 'name'))->toBe([...$upload, ...$upload])
        ->and(array_column(array_slice($run['events'], 1, 2), 'rows'))->toBe([$first, $first])
        ->and(array_column(array_slice($run['events'], 4, 2), 'rows'))->toBe([$both, $both])
        ->and($run['events'][2]['params'])->toBe(['filepath' => 'SITE/assets/files/team', 'filename' => 'notes.txt'])
        ->and($run['events'][5]['params'])->toBe(['filepath' => 'SITE/assets/files/team', 'filename' => 'more.txt'])
        ->and(file_get_contents("$this->team/notes.txt"))->toBe('notes');
});
