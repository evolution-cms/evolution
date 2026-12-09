<?php

require_once dirname(__DIR__, 4) . '/.github/scripts/prepare-extras-bundle.php';

test('the offline bundle accepts comma-separated Composer names', function () {
    expect(evoExtraNames(' elcreator/aimage, evolution-cms/emcp,elcreator/aimage,example/my--extra '))
        ->toBe(['elcreator/aimage', 'evolution-cms/emcp', 'example/my--extra']);
});

test('the offline bundle preserves existing Composer constraints and repositories', function () {
    $manifest = [
        'require' => ['elcreator/aimage' => '^1.0'],
        'repositories' => [['type' => 'artifact', 'url' => 'artifacts']],
    ];

    expect(evoExtraManifest($manifest, ['elcreator/aimage', 'evolution-cms/emcp']))
        ->toBe([
            'require' => ['elcreator/aimage' => '^1.0', 'evolution-cms/emcp' => '*'],
            'repositories' => $manifest['repositories'],
            'name' => 'evolutioncms/custom',
        ]);
});

test('the offline bundle rejects arguments and incomplete package lists', function (string $input) {
    expect(fn () => evoExtraNames($input))->toThrow(InvalidArgumentException::class);
})->with(['', 'vendor', 'vendor/package,', 'vendor/package:*', '--with-all-dependencies', 'vendor/package;id']);
