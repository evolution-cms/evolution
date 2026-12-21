<?php

use EvolutionCMS\Core;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\TranslationServiceProvider;

/**
 * A package that ships only some locales (sGallery: en, ru, uk) must not show its keys to a manager in
 * another language: the translator Laravel builds for the core falls back to app.fallback_locale.
 */
beforeEach(function () {
    $this->langPath = sys_get_temp_dir() . '/evo-translation-fallback-' . getmypid() . '-' . uniqid();
    foreach (['en' => 'Gallery', 'uk' => 'Галерея'] as $locale => $gallery) {
        mkdir($this->langPath . '/package/' . $locale, 0777, true);
        file_put_contents(
            $this->langPath . '/package/' . $locale . '/manager.php',
            '<?php return ' . var_export(['gallery' => $gallery], true) . ';'
        );
    }
    mkdir($this->langPath . '/core');

    $this->core = function (array $app): Core {
        $core = (new ReflectionClass(Core::class))->newInstanceWithoutConstructor();
        $core->instance('config', new Repository(['app' => $app]));
        $core->instance('files', new Filesystem());
        $core->instance('path.lang', $this->langPath . '/core');
        (new TranslationServiceProvider($core))->register();
        $core->make('translator')->addNamespace('package', $this->langPath . '/package');

        return $core;
    };
});

afterEach(function () {
    (new Filesystem())->deleteDirectory($this->langPath);
});

test('the fallback locale is the configured one', function () {
    $core = ($this->core)(['locale' => 'ja', 'fallback_locale' => 'en']);
    expect($core->getFallbackLocale())->toBe('en')
        ->and($core->make('translator')->getFallback())->toBe('en');

    // a site may name another one in core/custom/config/app.php
    $core = ($this->core)(['locale' => 'ja', 'fallback_locale' => 'uk']);
    expect($core->getFallbackLocale())->toBe('uk')
        ->and($core->make('translator')->getFallback())->toBe('uk');
});

test('a line missing in the current locale is read from the fallback, not shown as its key', function () {
    $translator = ($this->core)(['locale' => 'ja', 'fallback_locale' => 'en'])->make('translator');

    expect($translator->get('package::manager.gallery'))->toBe('Gallery')
        ->and($translator->get('package::manager.gallery', [], 'de'))->toBe('Gallery')
        ->and($translator->get('package::manager.gallery', [], 'uk'))->toBe('Галерея')
        // a key no locale has stays visible as before
        ->and($translator->get('package::manager.missing'))->toBe('package::manager.missing');
});

test('the manager language set after the translator exists keeps the fallback', function () {
    $core = ($this->core)(['locale' => 'en', 'fallback_locale' => 'en']);
    $translator = $core->make('translator');
    $core->setLocale('ja');

    expect($translator->getLocale())->toBe('ja')
        ->and($translator->get('package::manager.gallery'))->toBe('Gallery');
});
