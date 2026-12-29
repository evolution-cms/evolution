<?php

/**
 * An upload whose name is taken: the media browser asks (`ask`), numbers the new file (`rename`)
 * or replaces the existing one (`overwrite`), which needs what deleting that file needs, and the
 * revision of the file the user was asked about.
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

/** Asks about a taken name, then answers Overwrite; $between runs while the dialog is open. */
function uploadConflictOverwrite(object $test, array $options = [], ?callable $between = null, array $retry = []): array
{
    $asked = uploadConflictRun($test, ['onConflict' => 'ask'] + $options)['response'];
    expect($asked['revision'])->toMatch('/^[0-9a-f]{64}$/');
    if ($between !== null) {
        $between();
    }

    return uploadConflictRun($test, $retry + ['onConflict' => 'overwrite', 'approved' => $asked['revision']] + $options);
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
    mkdir($base . '/site/core/storage/bootstrap', 0777, true);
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
    $result = uploadConflictOverwrite($this);

    expect($result['response']['success'])->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'new'])
        ->and($result['rows'])->toBe(['assets/files/docs/report.txt:1'])
        ->and($result['events'])->toBe(['OnBeforeFileBrowserUpload:report.txt', 'OnFileBrowserUpload:report.txt', 'OnFileManagerUpload:report.txt']);
});

it('asks instead of replacing when the answer names no file, or a made-up one', function (array $options) {
    $result = uploadConflictRun($this, ['onConflict' => 'overwrite'] + $options);

    expect($result['response'])->toMatchArray(['success' => false, 'conflict' => true, 'overwrite' => true])
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'old']);
})->with(['none' => [[]], 'empty' => [['approved' => '']], 'wrong' => [['approved' => str_repeat('0', 64)]], 'array' => [['approved' => ['x']]]]);

it('asks again when the file changed while the dialog was open, and replaces it only after a new answer', function () {
    $again = uploadConflictOverwrite($this, [], fn () => file_put_contents($this->docs . '/report.txt', 'NEW'))['response'];

    expect($again)->toMatchArray(['success' => false, 'conflict' => true, 'name' => 'report.txt', 'overwrite' => true])
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'NEW']);

    $result = uploadConflictRun($this, ['onConflict' => 'overwrite', 'approved' => $again['revision']]);
    expect($result['response']['success'])->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'new']);
});

it('sees a change that keeps the size and the time of the file', function () {
    $file = $this->docs . '/report.txt';
    $time = filemtime($file);
    $again = uploadConflictOverwrite($this, [], function () use ($file, $time) {
        file_put_contents($file, 'odd');
        touch($file, $time);
    })['response'];

    expect($again['conflict'] ?? null)->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'odd']);
});

it('asks again when a plugin sends the second request to another file', function () {
    file_put_contents($this->docs . '/other.txt', 'old');
    $again = uploadConflictOverwrite($this, [], null, ['rename' => 'other.txt'])['response'];

    expect($again)->toMatchArray(['success' => false, 'conflict' => true, 'name' => 'other.txt'])
        ->and(uploadConflictFiles($this))->toBe(['other.txt' => 'old', 'report.txt' => 'old']);
});

it('asks again when a plugin changes the file during the second request', function () {
    $again = uploadConflictOverwrite($this, [], null, ['write' => [$this->docs . '/report.txt' => 'plugin']])['response'];

    expect($again)->toMatchArray(['success' => false, 'conflict' => true, 'name' => 'report.txt'])
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'plugin']);
});

it('does not use the answer for a file of the same name and contents in another folder', function () {
    mkdir($this->site . '/assets/files/other');
    file_put_contents($this->site . '/assets/files/other/report.txt', 'old');
    $again = uploadConflictOverwrite($this, [], null, ['dir' => 'files/other'])['response'];

    expect($again['conflict'] ?? null)->toBeTrue()
        ->and(file_get_contents($this->site . '/assets/files/other/report.txt'))->toBe('old')
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'old']);
});

it('stores the upload as a new file when the approved one is gone', function () {
    $result = uploadConflictOverwrite($this, [], fn () => unlink($this->docs . '/report.txt'));

    expect($result['response']['success'])->toBeTrue()
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'new']);
});

it('lets one of several simultaneous answers replace the file, and asks the others again', function () {
    $approved = uploadConflictRun($this, ['onConflict' => 'ask'])['response']['revision'];
    $running = [];
    foreach (range(1, 4) as $i) {
        $payload = base64_encode(json_encode([
            'db' => $this->db, 'groups' => [1], 'dir' => 'files/docs', 'name' => 'report.txt', 'content' => 'new' . $i,
            'onConflict' => 'overwrite', 'approved' => $approved,
        ]));
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 2) . '/Fixtures/media-browser-upload.php', $this->site, $payload],
            [1 => ['file', $this->base . "/out$i.json", 'w'], 2 => ['file', $this->base . "/err$i.txt", 'w']],
            $pipes
        );
        $running[$i] = $process;
    }
    array_map('proc_close', $running);
    $won = $asked = [];
    foreach (array_keys($running) as $i) {
        $response = json_decode(file_get_contents($this->base . "/out$i.json"), true)['response'] ?? null;
        expect($response)->toBeArray(file_get_contents($this->base . "/out$i.json") . file_get_contents($this->base . "/err$i.txt"));
        $response['success'] ? $won[] = 'new' . $i : $asked[] = $response['conflict'] ?? false;
    }

    expect($won)->toHaveCount(1)
        ->and($asked)->toBe([true, true, true])
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => $won[0]]);
});

it('replaces nothing when uploads cannot be locked', function () {
    $approved = uploadConflictRun($this, ['onConflict' => 'ask'])['response']['revision'];
    @unlink($this->site . '/core/storage/bootstrap/media-browser-upload.lock');
    rmdir($this->site . '/core/storage/bootstrap');
    $result = uploadConflictRun($this, ['onConflict' => 'overwrite', 'approved' => $approved]);

    expect($result['response'])->toMatchArray(['success' => false])->not->toHaveKey('conflict')
        ->and(uploadConflictFiles($this))->toBe(['report.txt' => 'old']);
});

it('keeps a file that takes the free name right before the upload is written', function (array $options, array $files, bool $asked) {
    $result = uploadConflictRun($this, $options + ['name' => 'fresh.txt', 'rival' => [$this->docs . '/fresh.txt' => 'rival']]);

    expect(uploadConflictFiles($this))->toBe($files + ['report.txt' => 'old'])
        ->and($result['response']['success'])->toBe(!$asked)
        ->and($result['response']['conflict'] ?? false)->toBe($asked);
})->with([
    'rename' => [['onConflict' => 'rename'], ['fresh(1).txt' => 'new', 'fresh.txt' => 'rival'], false],
    'no answer' => [[], ['fresh(1).txt' => 'new', 'fresh.txt' => 'rival'], false],
    'ask' => [['onConflict' => 'ask'], ['fresh.txt' => 'rival'], true],
    'overwrite' => [['onConflict' => 'overwrite'], ['fresh.txt' => 'rival'], true],
]);

it('stores simultaneous uploads of one free name without a lock, and loses none', function () {
    mkdir($this->site . '/assets/.thumbs/files', 0777, true); // the first visit makes it, not an upload
    rmdir($this->site . '/core/storage/bootstrap');
    $startAt = microtime(true) + 2;
    $running = [];
    foreach (range(1, 6) as $i) {
        $payload = base64_encode(json_encode([
            'db' => $this->db, 'groups' => [1], 'dir' => 'files/docs', 'name' => 'fresh.txt', 'content' => 'new' . $i,
            'onConflict' => $i > 3 ? 'ask' : 'rename', 'startAt' => $startAt,
        ]));
        $running[$i] = proc_open(
            [PHP_BINARY, dirname(__DIR__, 2) . '/Fixtures/media-browser-upload.php', $this->site, $payload],
            [1 => ['file', $this->base . "/out$i.json", 'w'], 2 => ['file', $this->base . "/err$i.txt", 'w']],
            $pipes
        );
    }
    array_map('proc_close', $running);
    $stored = ['old'];
    foreach (array_keys($running) as $i) {
        $response = json_decode(file_get_contents($this->base . "/out$i.json"), true)['response'] ?? null;
        expect($response)->toBeArray(file_get_contents($this->base . "/out$i.json") . file_get_contents($this->base . "/err$i.txt"));
        if ($response['success']) {
            $stored[] = 'new' . $i;
        } else {
            expect($i)->toBeGreaterThan(3)->and($response['conflict'] ?? false)->toBeTrue();
        }
    }
    $files = array_values(uploadConflictFiles($this));
    sort($files);
    sort($stored);

    expect($files)->toBe($stored)->and(count($stored))->toBeGreaterThanOrEqual(4);
});

it('does not offer or make a replacement of a file in a group the manager is not in', function () {
    $asked = uploadConflictRun($this, ['onConflict' => 'ask', 'groups' => [2]]);
    $forced = uploadConflictRun($this, ['onConflict' => 'overwrite', 'groups' => [2]]);

    expect($asked['response'])->toMatchArray(['conflict' => true, 'overwrite' => false, 'revision' => ''])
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
