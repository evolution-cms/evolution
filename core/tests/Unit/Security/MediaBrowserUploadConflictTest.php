<?php

/**
 * An upload whose name is taken: the media browser asks (`ask`), numbers the new file (`rename`)
 * or replaces the existing one (`overwrite`), which needs what deleting that file needs.
 */

function uploadConflictRun(object $test, array $options): array
{
    $output = evoRunPhp(dirname(__DIR__, 2) . '/Fixtures/media-browser-upload.php', [
        $test->site,
        base64_encode(json_encode($options + [
            'db' => $test->db, 'groups' => [1], 'dir' => 'files/docs', 'name' => 'report.txt', 'content' => 'new',
        ])),
    ]);
    $decoded = json_decode($output, true);
    expect($decoded)->toBeArray($output)->and($decoded['tmpLeft'])->toBeFalse();

    return $decoded;
}

/** @return array<string, string> name => contents of assets/files/docs */
function uploadConflictFiles(object $test): array
{
    $files = [];
    foreach (array_diff(scandir($test->docs), ['.', '..']) as $name) {
        $files[$name] = is_file($test->docs . '/' . $name) ? file_get_contents($test->docs . '/' . $name) : '(dir)';
    }

    return $files;
}

beforeEach(function () {
    $base = str_replace('\\', '/', sys_get_temp_dir()) . '/evo-upload-conflict-' . bin2hex(random_bytes(6));
    mkdir($base . '/site/assets/files/docs', 0777, true);
    mkdir($base . '/site/manager');
    mkdir($base . '/site/core');
    $this->base = str_replace('\\', '/', realpath($base));
    $this->site = $this->base . '/site';
    $this->docs = $this->site . '/assets/files/docs';
    $this->db = $this->base . '/groups.sqlite';
    file_put_contents($this->docs . '/report.txt', 'old');
    $pdo = new PDO('sqlite:' . $this->db);
    $pdo->exec('CREATE TABLE file_groups (id INTEGER PRIMARY KEY AUTOINCREMENT, document_group INTEGER NOT NULL, file VARCHAR(255) NOT NULL)');
    $pdo->exec("INSERT INTO file_groups (document_group, file) VALUES (1, 'assets/files/docs/report.txt')");
    $pdo = null;
});

afterEach(function () {
    if (!isset($this->base) || !is_dir($this->base)) {
        return;
    }
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->base, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($this->base);
});

it('writes nothing and says what can be chosen when asked first', function () {
    $result = uploadConflictRun($this, ['onConflict' => 'ask']);

    expect($result['response'])->toMatchArray(['success' => false, 'conflict' => true, 'name' => 'report.txt', 'overwrite' => true])
        ->and(array_key_first($result['response']))->toBe('success')
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'old'])
        ->and($result['events'])->toBe(['OnBeforeFileBrowserUpload:report.txt']);
});

it('treats an unknown answer as a question, never as permission to replace', function () {
    expect(uploadConflictRun($this, ['onConflict' => 'replace'])['response']['conflict'])->toBeTrue()
        ->and(uploadConflictRun($this, ['onConflict' => ['overwrite']])['response']['conflict'])->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'old']);
});

it('stores a free name at once, whatever the answer would be', function (string $answer) {
    expect(uploadConflictRun($this, ['onConflict' => $answer, 'name' => 'fresh.txt'])['response']['success'])->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['fresh.txt' => 'new', 'report.txt' => 'old']);
})->with(['ask', 'rename', 'overwrite']);

it('numbers the new file on rename, and for a client that sends no answer', function (array $options) {
    $result = uploadConflictRun($this, $options);

    expect($result['response']['success'])->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['report(1).txt' => 'new', 'report.txt' => 'old'])
        ->and($result['events'])->toContain('OnFileBrowserUpload:report(1).txt');
})->with(['rename' => [['onConflict' => 'rename']], 'no answer' => [[]]]);

it('replaces the file on overwrite, which keeps its file groups and leaves nothing beside it', function () {
    $result = uploadConflictRun($this, ['onConflict' => 'overwrite']);

    expect($result['response']['success'])->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'new'])
        ->and($result['rows'])->toBe(['assets/files/docs/report.txt:1'])
        ->and($result['events'])->toBe(['OnBeforeFileBrowserUpload:report.txt', 'OnFileBrowserUpload:report.txt', 'OnFileManagerUpload:report.txt']);
});

it('does not offer or make a replacement of a file in a group the manager is not in', function () {
    $asked = uploadConflictRun($this, ['onConflict' => 'ask', 'groups' => [2]]);
    $forced = uploadConflictRun($this, ['onConflict' => 'overwrite', 'groups' => [2]]);

    expect($asked['response'])->toMatchArray(['conflict' => true, 'overwrite' => false])
        ->and($forced['response']['success'])->toBeFalse()
        ->and($forced['response'])->not->toHaveKey('conflict')
        ->and(implode("\n", $forced['log']))->toContain('report.txt')
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'old']);
});

it('decides on the name a plugin gave the upload', function () {
    $result = uploadConflictRun($this, ['onConflict' => 'ask', 'name' => 'fresh.txt', 'rename' => 'report.txt']);

    expect($result['response'])->toMatchArray(['conflict' => true, 'name' => 'report.txt'])
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'old']);
});

it('refuses an executable name before it looks for a conflict', function () {
    file_put_contents($this->docs . '/run.php', 'old');
    $result = uploadConflictRun($this, [
        'onConflict' => 'overwrite', 'name' => 'fresh.txt', 'rename' => 'run.php',
        'denied' => ['save_snippet', 'save_plugin', 'save_module'],
    ]);

    expect($result['response']['success'])->toBeFalse()
        ->and($result['response'])->not->toHaveKey('conflict')
        ->and(file_get_contents($this->docs . '/run.php'))->toBe('old');
});

it('never replaces a folder', function () {
    mkdir($this->docs . '/folder.txt');

    expect(uploadConflictRun($this, ['onConflict' => 'ask', 'name' => 'folder.txt'])['response'])->toMatchArray(['conflict' => true, 'overwrite' => false])
        ->and(uploadConflictRun($this, ['onConflict' => 'overwrite', 'name' => 'folder.txt'])['response']['success'])->toBeFalse()
        ->and(is_dir($this->docs . '/folder.txt'))->toBeTrue();
});

it('never replaces or writes through a link', function () {
    file_put_contents($this->base . '/outside.txt', 'outside');
    if (!@symlink($this->base . '/outside.txt', $this->docs . '/link.txt')) {
        $this->markTestSkipped('symlinks are not available');
    }

    expect(uploadConflictRun($this, ['onConflict' => 'ask', 'name' => 'link.txt'])['response'])->toMatchArray(['conflict' => true, 'overwrite' => false])
        ->and(uploadConflictRun($this, ['onConflict' => 'overwrite', 'name' => 'link.txt'])['response']['success'])->toBeFalse()
        ->and(is_link($this->docs . '/link.txt'))->toBeTrue()
        ->and(file_get_contents($this->base . '/outside.txt'))->toBe('outside');
});
