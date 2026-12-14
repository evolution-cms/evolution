<?php

/**
 * The Files module fires a file's upload events once that file carries the folder's groups, so a
 * listener (a backup, a sync) reads the same state the manager leaves. Run against a SQLite
 * file_groups table.
 */

beforeEach(function () {
    $base = str_replace('\\', '/', sys_get_temp_dir()) . '/evo-fm-upload-' . bin2hex(random_bytes(6));
    foreach (['site/assets/files/team', 'site/manager', 'site/core'] as $dir) {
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

function uploadEventsRun(string $base, string $site, string $db, array $files): array
{
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $server = new Symfony\Component\Process\Process(
        [PHP_BINARY, '-d', 'opcache.enable=0', '-S', $address, dirname(__DIR__, 2) . '/Fixtures/file-manager-upload-events.php'],
        $base,
        ['FM_UPLOAD_EVENTS' => base64_encode(json_encode(['site' => $site, 'db' => $db]))]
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
    $body = "--$boundary\r\nContent-Disposition: form-data; name=\"path\"\r\n\r\nassets/files/team\r\n";
    foreach ($files as $name => $content) {
        $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"userfile[]\"; filename=\"$name\"\r\n"
            . "Content-Type: text/plain\r\n\r\n$content\r\n";
    }
    $body .= "--$boundary--\r\n";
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

    return $run;
}

it('fires each upload\'s events once that file carries the folder\'s groups, file by file', function () {
    $run = uploadEventsRun($this->base, $this->site, $this->db, ['notes.txt' => 'notes', 'more.txt' => 'more']);
    $first = ['assets/files/team/notes.txt:1', 'assets/files/team:1'];
    $both = ['assets/files/team/more.txt:1', 'assets/files/team/notes.txt:1', 'assets/files/team:1'];
    $upload = ['OnBeforeFileBrowserUpload', 'OnFileManagerUpload', 'OnFileBrowserUpload'];

    // each file is told about before the next one is stored, as before
    expect(array_column($run['events'], 'name'))->toBe([...$upload, ...$upload])
        ->and(array_column(array_slice($run['events'], 1, 2), 'rows'))->toBe([$first, $first])
        ->and(array_column(array_slice($run['events'], 4, 2), 'rows'))->toBe([$both, $both])
        ->and($run['events'][1]['params'])->toBe(['filepath' => 'SITE/assets/files/team', 'filename' => 'notes.txt'])
        ->and($run['events'][5]['params'])->toBe(['filepath' => 'SITE/assets/files/team', 'filename' => 'more.txt'])
        ->and($run['rows'])->toBe($both)
        ->and(file_get_contents("$this->team/notes.txt"))->toBe('notes');
});

it('gives a replaced file no folder groups, before or after its events', function () {
    $run = uploadEventsRun($this->base, $this->site, $this->db, ['kept.txt' => 'new']);

    expect(array_column($run['events'], 'name'))->toBe(['OnBeforeFileBrowserUpload', 'OnFileManagerUpload', 'OnFileBrowserUpload'])
        ->and(array_column($run['events'], 'rows'))->each->toBe(['assets/files/team:1'])
        ->and($run['rows'])->toBe(['assets/files/team:1'])
        ->and(file_get_contents("$this->team/kept.txt"))->toBe('new');
});
