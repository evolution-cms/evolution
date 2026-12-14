<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;

// Issue #2728: `{{ }}` escapes once already, so an escape helper inside it shows entities as text
// (`f&uuml;r` for `für`, `&bdquo;` for `„`).

function managerViewSingleEscapeRoot(): string
{
    return dirname(__DIR__, 4);
}

/**
 * Renders the shipped line of $view that contains $needle (only the part $fragment matches, when
 * given), with the configured charset fixed.
 */
function renderShippedManagerViewLine(string $view, string $needle, array $data, ?string $fragment = null): string
{
    $lines = file(managerViewSingleEscapeRoot() . '/manager/views/' . $view);
    $matches = array_values(array_filter($lines, fn ($line) => str_contains($line, $needle)));
    expect($matches)->toHaveCount(1);

    $template = $matches[0];
    if ($fragment !== null) {
        expect(preg_match($fragment, $template, $part))->toBe(1);
        $template = $part[0];
    }
    $template = str_replace(
        ["evo()->getConfig('modx_charset')", "EvolutionCMS()->getConfig('modx_charset')"],
        "'UTF-8'",
        $template
    );

    $cache = sys_get_temp_dir() . '/evo-blade-single-escape-tests';
    if (!is_dir($cache)) {
        mkdir($cache, 0777, true);
    }
    $compiled = (new BladeCompiler(new Filesystem(), $cache))->compileString($template);

    extract($data, EXTR_SKIP);
    ob_start();
    eval('?>' . $compiled);

    return trim((string) ob_get_clean());
}

test('no manager Blade echo runs an escape helper of its own', function () {
    $root = managerViewSingleEscapeRoot();
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/manager/views', FilesystemIterator::SKIP_DOTS));
    $found = [];

    foreach ($files as $file) {
        if (!str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        $source = (string) file_get_contents($file->getPathname());
        if (preg_match_all('/\{\{(?:(?!\}\}).)*\b(?:entities|html_escape|htmlentities|htmlspecialchars)\s*\(/s', $source, $m)) {
            $found[] = substr($file->getPathname(), strlen($root) + 1) . ': ' . implode(' | ', $m[0]);
        }
    }

    expect($found)->toBe([]);
});

test('the resource overview shows the page title as typed, escaped once', function () {
    $content = ['pagetitle' => 'Test „Titel“ – für <b>Häuser</b>'];

    $heading = renderShippedManagerViewLine('page/3.blade.php', "iconv_substr(\$content['pagetitle'], 0, 50", compact('content'));
    expect($heading)->toBe('Test „Titel“ – für &lt;b&gt;Häuser&lt;/b&gt;');

    // the rest of the children tab line needs the manager theme
    $children = renderShippedManagerViewLine('page/3.blade.php', '(<strong>{{', compact('content'), '/<strong>.*?<\\/strong>/');
    expect($children)->toBe('<strong>Test „Titel“ – für &lt;b&gt;Häuser&lt;/b&gt;</strong>');
});

test('the heading of the resource overview cuts the title before escaping it', function () {
    $content = ['pagetitle' => str_repeat('ä', 49) . '&b'];

    $heading = renderShippedManagerViewLine('page/3.blade.php', "iconv_substr(\$content['pagetitle'], 0, 50", compact('content'));

    expect($heading)->toBe(str_repeat('ä', 49) . '&amp;');
});

test('the manager frame passes the dt parameter on, escaped once', function () {
    $previous = $_REQUEST;
    $_REQUEST = ['dt' => 'a&b "c"'];

    try {
        $field = renderShippedManagerViewLine('frame/1.blade.php', 'name="dt"', []);
        $_REQUEST = ['dt' => ['x']];
        $arrayField = renderShippedManagerViewLine('frame/1.blade.php', 'name="dt"', []);
    } finally {
        $_REQUEST = $previous;
    }

    expect($field)->toBe('<input type="hidden" name="dt" value="a&amp;b &quot;c&quot;" />')
        ->and($arrayField)->toBe('<input type="hidden" name="dt" value="" />');
});

test('the search form keeps what was searched for, escaped once', function () {
    $previous = $_REQUEST;
    $_REQUEST = [
        'searchfields' => 'für "Häuser" <script>',
        'url' => '/über?a=1&b=2',
        'content' => '„Titel“',
    ];

    try {
        $searchfields = renderShippedManagerViewLine('page/search.blade.php', "'searchfields', '', 'is_scalar'", []);
        $url = renderShippedManagerViewLine('page/search.blade.php', "'url', '', 'is_scalar'", []);
        $text = renderShippedManagerViewLine('page/search.blade.php', "'content', '', 'is_scalar'", []);
    } finally {
        $_REQUEST = $previous;
    }

    expect($searchfields)->toBe('value="für &quot;Häuser&quot; &lt;script&gt;" />')
        ->and($url)->toBe('value="/über?a=1&amp;b=2" />')
        ->and($text)->toBe('value="„Titel“" />');
});
