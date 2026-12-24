<?php

test('the frame script leaves tab iframes to evo.js, which creates them later', function () {
    $root = dirname(__DIR__, 4);
    $frame = file_get_contents($root . '/manager/views/frame/1.blade.php');
    $script = file_get_contents($root . '/manager/media/style/default/js/evo.js');

    // no tab exists while the page is parsed, and an HTMLCollection has no setAttribute()
    expect($frame)->toContain("document.getElementById('mainframe').setAttribute('scrolling', 'no');")
        ->not->toContain('getElementsByClassName("tabframes")')
        ->and($script)->toMatch('~iPhone\\|iPad\\|iPod/i\\.test\\(navigator\\.userAgent\\)\\) \\{\\s+this\\.page\\.innerHTML = \'<iframe class="tabframes"[^;]+scrolling="no"~');
});
