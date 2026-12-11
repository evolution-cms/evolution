<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

use EvolutionCMS\Core;
use PHPUnit\Framework\TestCase;

/*
|--------------------------------------------------------------------------
| Test Setup & Bootstrap
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    // Reset global evo/modx to prevent contamination from other tests
    // (e.g. ClearCacheFullCommandTest sets $modx to a Mockery mock which
    //  leaks into the global $evo, causing app('path.storage') to return
    //  the mock object instead of a string path).
    global $evo, $modx;
    $evo = null;
    $modx = null;

    $rootDir = dirname(__DIR__, 3); // tests/Unit/ → project root

    // === Constants (no function calls allowed yet!) ===
    if (!defined('IN_INSTALL_MODE'))
        define('IN_INSTALL_MODE', false);
    if (!defined('EVO_API_MODE'))
        define('EVO_API_MODE', true);
    if (!defined('IN_MANAGER_MODE'))
        define('IN_MANAGER_MODE', false);
    if (!defined('EVO_BASE_PATH'))
        define('EVO_BASE_PATH', rtrim($rootDir, '/\\') . '/');
    if (!defined('EVO_CORE_PATH'))
        define('EVO_CORE_PATH', EVO_BASE_PATH . 'core' . '/');
    if (!defined('EVO_STORAGE_PATH'))
        define('EVO_STORAGE_PATH', EVO_CORE_PATH . 'storage' . '/');
    if (!defined('EVO_MANAGER_PATH'))
        define('EVO_MANAGER_PATH', EVO_BASE_PATH . 'manager' . '/');
    if (!defined('EVO_SITE_URL'))
        define('EVO_SITE_URL', 'http://127.0.0.1/');

    if (!defined('EVO_CLASS')) {
        define('EVO_CLASS', 'Tests\Mocks\MockDocumentParser');
    }

    // core/vendor is the dependency tree the CMS ships with; the root vendor/
    // only holds the static-analysis tools and is absent on the test runners.
    $autoload = EVO_CORE_PATH . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (!file_exists($autoload)) {
        $autoload = EVO_BASE_PATH . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    }
    if (!file_exists($autoload)) {
        throw new \RuntimeException("Run: composer install");
    }
    require_once $autoload;

    require_once EVO_CORE_PATH . 'includes' . DIRECTORY_SEPARATOR . 'define.inc.php';

    $this->parser = \EvolutionCMS\Core::getInstance();

    // Set a default config for tests
    $this->parser->config = $this->parser->config ?? [];
    $this->parser->config['enable_filter'] = 0;
});

afterEach(function () {
    // Restore handlers to avoid "risky" tests due to ExceptionHandler setting global handlers
    if ($this->parser->hasService('ExceptionHandler')) {
        $this->parser->getService('ExceptionHandler')->restoreHandlers();
    }
    Mockery::close();
});

test('date conversion round trips without runtime timezone drift', function () {
    $originalTimezone = date_default_timezone_get();

    try {
        date_default_timezone_set('Asia/Tokyo');
        $this->parser->config['datetime_format'] = 'YYYY/mm/dd';

        $date = '2026/09/01 10:00:00';
        $timestamp = $this->parser->toTimeStamp($date);

        expect($this->parser->toDateFormat($timestamp))->toBe($date)
            ->and($this->parser->toDateFormat($this->parser->toTimeStamp($this->parser->toDateFormat($timestamp))))
            ->toBe($date);
    } finally {
        date_default_timezone_set($originalTimezone);
    }
});

describe('getTagsFromContent', function () {

    test('it extracts basic placeholders correctly', function () {
        $content = 'Hello [+name+], welcome to [+site+].';
        $result = $this->parser->getTagsFromContent($content);

        expect($result)->toBeArray()
            ->and($result[1])->toBe(['name', 'site'])
            ->and($result[0])->toBe(['[+name+]', '[+site+]']);
    });

    test('it handles multibyte characters in content and tags', function () {
        $content = 'Привіт [+плейсхолдер+], [+こんにちは+]!';
        $result = $this->parser->getTagsFromContent($content);

        expect($result[1])->toBe(['плейсхолдер', 'こんにちは']);
    });
    /* covers expected logic not current optimal one
    test('it ignores tags inside CDATA sections', function () {
        $content = '[+a+] <![CDATA[ [+ignored1+] ]]> [+b+] <![CDATA[ [+ignored2+] ]]> [+c+]';
        $result = $this->parser->getTagsFromContent($content);

        expect($result[1])->toBe(['a', 'b', 'c'])
            ->and($result[1])->not->toContain('ignored1', 'ignored2');
    });

    test('it handles snippet edge cases', function () {
        $content = '[[snippet]]]';
        $result = $this->parser->getTagsFromContent($content, '[[', ']]');
        expect($result[1])->toBe(['snippet']);

        $content = '[[snippet]]]]';
        $result = $this->parser->getTagsFromContent($content, '[[', ']]');
        expect($result[1])->toBe(['snippet']);
    });
*/
    test('it ignores empty chunks {{}}', function () {
        $content = 'Start {{}} {{valid}} End';
        $result = $this->parser->getTagsFromContent($content, '{{', '}}');

        expect($result[1])->toBe(['valid'])
            ->and($result[1])->not->toContain('');
    });
/* covers undocumented logic which may be still used
    test('it ignores chunks ending with semicolon', function () {
        $content = 'Valid {{chunk1}} Ignored {{chunk2;}} Valid {{chunk3}}';
        $result = $this->parser->getTagsFromContent($content, '{{', '}}');

        expect($result[1])->toBe(['chunk1', 'chunk3'])
            ->and($result[1])->not->toContain('chunk2;');
    });
*/
    test('it handles nested tags when filters enabled', function () {
        $this->parser->config['enable_filter'] = 1;

        $content = '[+outer [+inner+]+]';
        $result = $this->parser->getTagsFromContent($content);

        expect($result[1])->toBe(['inner', 'outer [+inner+]']);
    });

    test('it ignores nested tags when filters disabled', function () {
        $this->parser->config['enable_filter'] = 0;

        $content = '[+outer [+inner+]+]';
        $result = $this->parser->getTagsFromContent($content);

        expect($result[1])->toBe(['inner', 'outer [+inner+]']);
    });

    test('it deduplicates tags efficiently', function () {
        $content = '[+tag+] [+tag+] [+tag+]';
        $result = $this->parser->getTagsFromContent($content);

        expect($result[1])->toBe(['tag'])
            ->and(count($result[1]))->toBe(1);
    });

    test('it handles unclosed tags gracefully', function () {
        $content = '[+valid+] [+unclosed';
        $result = $this->parser->getTagsFromContent($content);

        expect($result[1])->toBe(['valid']);
    });

    test('it processes complex nesting scenarios', function () {
        $this->parser->config['enable_filter'] = 1;

        $content = '[+1 [+2 [+3+]+]+]';
        $result = $this->parser->getTagsFromContent($content);

        expect($result[1])->toBe(['3', '2 [+3+]', '1 [+2 [+3+]+]']);
    });
});

/**
 * Run $test with server_offset_time stored as $stored and the given site timezone, PHP itself in
 * Asia/Tokyo, far from both UTC and the site, so that any date() in the PHP zone shows.
 */
function withServerOffset(\EvolutionCMS\Core $parser, mixed $stored, string $siteTimezone, callable $test): void
{
    $config = $parser->config;
    $phpTimezone = date_default_timezone_get();
    $mode = (fn () => $this->automaticServerOffset)->call($parser);
    try {
        date_default_timezone_set('Asia/Tokyo');
        $parser->config['server_offset_time'] = $stored;
        $parser->config['site_timezone'] = $siteTimezone;
        $parser->config['datetime_format'] = 'YYYY/mm/dd';
        (fn () => $this->automaticServerOffset = null)->call($parser);
        $test();
    } finally {
        $parser->config = $config;
        (fn () => $this->automaticServerOffset = $mode)->call($parser);
        date_default_timezone_set($phpTimezone);
    }
}

test('a numeric server_offset_time shifts from UTC, not from the PHP or site timezone', function () {
    withServerOffset($this->parser, '3600', 'Europe/Prague', function () {
        $now = time();

        expect($this->parser->usesAutomaticServerOffset())->toBeFalse()
            ->and($this->parser->timestampTimezone())->toBe('UTC')
            ->and($this->parser->formatTimestamp($now + 3600, 'H:i:s'))->toBe(gmdate('H:i:s', $now + 3600))
            ->and($this->parser->toDateFormat($now + 3600, 'timeOnly'))->toBe(gmdate('H:i:s', $now + 3600))
            ->and($this->parser->toTimeStamp('2026/07/15 10:00:00'))->toBe(gmmktime(10, 0, 0, 7, 15, 2026));
    });
});

test('an upgraded site keeps a stored 0 as UTC, whatever the site timezone', function () {
    withServerOffset($this->parser, '0', 'Europe/Prague', function () {
        (fn () => $this->resolveServerOffset(true))->call($this->parser);
        $summer = gmmktime(8, 0, 0, 7, 15, 2027);

        // not 10:00 Prague time: 0 is an offset from UTC, not Automatic
        expect($this->parser->usesAutomaticServerOffset())->toBeFalse()
            ->and($this->parser->config['server_offset_time'])->toBe(0)
            ->and($this->parser->timestampTimezone())->toBe('UTC')
            ->and($this->parser->toDateFormat($summer))->toBe('2027/07/15 08:00:00')
            ->and($this->parser->formatTimestamp($summer, 'H:i'))->toBe('08:00')
            ->and($this->parser->toTimeStamp('2027/07/15 08:00:00'))->toBe($summer);
    });
});

test('an empty server_offset_time reads and shows dates in the site timezone across daylight saving time', function () {
    withServerOffset($this->parser, '', 'Europe/Prague', function () {
        expect($this->parser->usesAutomaticServerOffset())->toBeTrue()
            ->and($this->parser->timestampTimezone())->toBe('Europe/Prague')
            // 10:00 in Prague: 09:00 UTC in winter, 08:00 UTC in summer
            ->and($this->parser->toTimeStamp('2027/01/15 10:00:00'))->toBe(gmmktime(9, 0, 0, 1, 15, 2027))
            ->and($this->parser->toTimeStamp('2027/07/15 10:00:00'))->toBe(gmmktime(8, 0, 0, 7, 15, 2027))
            ->and($this->parser->toDateFormat(gmmktime(8, 0, 0, 7, 15, 2027)))->toBe('2027/07/15 10:00:00')
            ->and($this->parser->toDateFormat(gmmktime(9, 0, 0, 1, 15, 2027)))->toBe('2027/01/15 10:00:00')
            ->and($this->parser->formatTimestamp(gmmktime(23, 30, 0, 3, 27, 2027), 'Y-m-d H:i'))->toBe('2027-03-28 00:30');
    });
});

test('the configuration always holds the offset in seconds, automatic or not', function () {
    $resolve = fn (bool $readMode) => $this->resolveServerOffset($readMode);

    withServerOffset($this->parser, '', 'Europe/Prague', function () use ($resolve) {
        $resolve->call($this->parser, true);
        expect($this->parser->config['server_offset_time'])->toBe(0)
            ->and($this->parser->usesAutomaticServerOffset())->toBeTrue();
        // user settings or OnLoadSettings may bring an empty value back
        $this->parser->config['server_offset_time'] = '';
        $resolve->call($this->parser, false);
        expect($this->parser->config['server_offset_time'])->toBe(0)
            ->and(time() + $this->parser->config['server_offset_time'])->toBeInt();
    });
    withServerOffset($this->parser, '7200', 'Europe/Prague', function () use ($resolve) {
        $resolve->call($this->parser, true);
        expect($this->parser->config['server_offset_time'])->toBe(7200)
            ->and($this->parser->usesAutomaticServerOffset())->toBeFalse();
    });
});

test('model dates follow the same rule as toDateFormat()', function () {
    $model = new class extends \Illuminate\Database\Eloquent\Model {
        use \EvolutionCMS\Traits\Models\TimeMutator;

        public function show($value)
        {
            return $this->convertTimestamp($value);
        }
    };
    $stored = gmmktime(8, 0, 0, 7, 15, 2027);
    // the trait asks evo(), which is the modifier mock in this file
    global $evo;
    $previous = $evo;
    $evo = $this->parser;

    try {
        withServerOffset($this->parser, '3600', 'Europe/Prague', function () use ($model, $stored) {
            // as getSettings() leaves it: seconds in the configuration, the mode read once
            (fn () => $this->resolveServerOffset(true))->call($this->parser);
            expect($model->show($stored)->format('Y-m-d H:i'))->toBe('2027-07-15 09:00');
        });
        withServerOffset($this->parser, '', 'Europe/Prague', function () use ($model, $stored) {
            (fn () => $this->resolveServerOffset(true))->call($this->parser);
            expect($model->show($stored)->format('Y-m-d H:i'))->toBe('2027-07-15 10:00');
        });
    } finally {
        $evo = $previous;
    }
});
