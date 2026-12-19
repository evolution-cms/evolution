<?php

/** Execute the view's actual language expression, supplying only its lexicon lookup. */
function frameLanguageJson(array $lexicon): string
{
    $frame = file_get_contents(dirname(__DIR__, 4) . '/manager/views/frame/1.blade.php');
    if (!preg_match('/lang:\s*\{\{\s*(js_json\(.*?)\s*\}\},\s*style:/s', $frame, $match)) {
        throw new RuntimeException('Manager frame language expression not found');
    }

    $lookup = static fn (string $key) => $lexicon[$key] ?? null;
    $expression = str_replace('ManagerTheme::getLexicon(', '$lookup(', $match[1]);

    return (string) eval('return ' . $expression . ';');
}

test('manager confirmation messages decode legacy newline markers before JSON encoding', function (string $locale) {
    $_lang = [];
    include dirname(__DIR__, 3) . '/lang/' . $locale . '/global.php';

    $decoded = json_decode(frameLanguageJson($_lang), true, 512, JSON_THROW_ON_ERROR);

    foreach (['confirm_empty_trash', 'confirm_delete_resource'] as $key) {
        expect($_lang[$key])->toContain('\\n')
            ->and($decoded[$key])->toBe(str_replace('\\n', "\n", $_lang[$key]))
            ->and($decoded[$key])->toContain("\n")
            ->not->toContain('\\n');
    }
})->with(['English' => 'en', 'Ukrainian' => 'uk']);

test('manager language normalization preserves real newlines and ordinary values', function () {
    $values = [
        'confirm_empty_trash' => "Empty the trash?\n\nProceed?",
        'confirm_publish' => 'Publish "Home"?',
        'working' => 'Working…',
        'loading_menu' => 'A literal \\t marker',
        'already_deleted' => false,
        'paging_prev' => 7,
        'collapse_tree' => null,
    ];
    $decoded = json_decode(frameLanguageJson($values), true, 512, JSON_THROW_ON_ERROR);

    foreach ($values as $key => $value) {
        expect($decoded[$key])->toBe($value);
    }
});

test('js_json itself keeps literal newline markers unchanged', function () {
    $values = ['literal' => 'First\\nSecond', 'real' => "First\nSecond", 'label' => 'Open "Home"'];

    expect(json_decode((string) js_json($values), true, 512, JSON_THROW_ON_ERROR))->toBe($values);
});
