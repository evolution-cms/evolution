<?php

/*
| The resource preview iframe loads the front-end's rendering of whatever content a manager
| (possibly a limited editor, not the one previewing) saved on the resource. Without a sandbox,
| same-origin script there can reach window.top, read the manager's CSRF meta tag, and ride the
| previewing manager's session into a same-origin request. This pins the mitigation in place.
*/

it('sandboxes the resource preview iframe without allow-same-origin', function () {
    $source = file_get_contents(dirname(__DIR__, 4) . '/manager/views/page/3.blade.php');

    expect($source)->toContain('id="previewIframe"')
        ->and($source)->toMatch('/<iframe[^>]*id="previewIframe"[^>]*sandbox="([^"]*)"/');

    preg_match('/<iframe[^>]*id="previewIframe"[^>]*sandbox="([^"]*)"/', $source, $matches);
    $tokens = explode(' ', trim($matches[1]));

    expect($tokens)->not->toContain('allow-same-origin')
        ->and($tokens)->toContain('allow-scripts');
});

it('opens the frontend in a new tab and isolates the preview response', function () {
    $root = dirname(__DIR__, 4);
    $source = file_get_contents($root . '/manager/actions/mutate_content.dynamic.php');
    $frontend = file_get_contents($root . '/index.php');

    expect($source)->toContain("media/script/preview-target-helper.js')")
        ->and($source)->toContain('evoPreviewTargetHelper.openPreview(preview, isReference, window)')
        ->and($source)->not->toContain('evoPreviewOverlay', 'openSandboxedPreview');
    expect($frontend)->toContain("if ((\$_GET['z'] ?? '') === 'manprev') {")
        ->and($frontend)->toContain("header('Content-Security-Policy: sandbox allow-scripts allow-forms allow-popups', false);");
});

/*
| "Save and continue" saves over XHR and keeps the page, so a URL rendered into it goes stale once
| the alias changes. 3.5.9 rendered makeUrl($id) there and previewed the old alias; the id-based
| URL is resolved by the front-end at click time.
*/

it('previews a document by id so an alias saved in place is followed', function () {
    $source = file_get_contents(dirname(__DIR__, 4) . '/manager/actions/mutate_content.dynamic.php');

    expect(preg_match('/^\s*view: function\(\) \{\n(.*?)^\s{8}\}\n/ms', $source, $matches))->toBe(1);

    expect($matches[1])->toContain("var target = site + 'index.php?id=<?= (int) \$id ?>&z=manprev';")
        ->and($matches[1])->not->toContain('makeUrl')
        ->and($matches[1])->not->toContain('<?= $content[');
});

it('opens only http(s) targets and sandboxes every same-origin one', function () {
    $node = (new Symfony\Component\Process\ExecutableFinder())->find('node');
    if ($node === null) {
        $this->markTestSkipped('Node.js is not installed.');
    }

    $test = dirname(__DIR__, 4) . '/manager/media/script/tests/preview-target-helper.test.js';
    $output = evoRunCommand(escapeshellarg($node) . ' --test ' . escapeshellarg($test) . ' 2>&1', $exitCode);

    expect($exitCode)->toBe(0, $output);
});
