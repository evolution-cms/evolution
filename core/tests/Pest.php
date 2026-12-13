<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

// The autoloader is classmap-authoritative (core/composer.json) and tests/ stays out of the classmap,
// so Composer never falls back to the Tests\ PSR-4 mapping: test runs load those classes here.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Tests\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen('Tests\\'))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

pest()->extend(Tests\TestCase::class)->in('Feature');

// errors silenced with @ stay out of the results, see the trait (Tests\TestCase, and with it
// every Feature test and class-style test, uses it already)
pest()->use(Tests\Support\HonoursErrorSuppression::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Runs $command and returns its output, lines joined with "\n"; $exitCode receives its exit
 * code. ExecWithFallback tries exec(), passthru(), proc_open() and popen() in turn, so a test
 * still runs where some of them are disabled; it throws when none is available.
 */
function evoRunCommand(string $command, ?int &$exitCode = null): string
{
    $output = [];
    \ExecWithFallback\ExecWithFallback::exec($command, $output, $exitCode);

    return implode("\n", $output);
}

/**
 * Runs the PHP script $script in a fresh PHP process, for what must not leak between tests
 * (constants, globals, loaded classes). stderr joins the output unless $captureStderr is false;
 * then it goes to $stderr instead, never to the console of the test run.
 *
 * @param string[] $args passed to the script, each shell-escaped (on Windows escapeshellarg()
 *                       turns " % ! into spaces)
 */
function evoRunPhp(string $script, array $args = [], ?int &$exitCode = null, bool $captureStderr = true, ?string &$stderr = null): string
{
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script);
    foreach ($args as $arg) {
        $command .= ' ' . escapeshellarg((string) $arg);
    }
    $stderr = '';
    if ($captureStderr) {
        return evoRunCommand($command . ' 2>&1', $exitCode);
    }

    $stderrFile = tempnam(sys_get_temp_dir(), 'evo-stderr-');
    try {
        $output = evoRunCommand($command . ' 2>' . escapeshellarg($stderrFile), $exitCode);
        $stderr = (string) file_get_contents($stderrFile);
    } finally {
        @unlink($stderrFile);
    }

    return $output;
}

/**
 * Runs $fn as a process started with "artisan -q" does: Symfony sets SHELL_VERBOSITY=-1 for the process
 * (environment, $_ENV and $_SERVER), and every process it starts inherits it.
 */
function evoUnderQuietArtisan(callable $fn)
{
    putenv('SHELL_VERBOSITY=-1');
    $_ENV['SHELL_VERBOSITY'] = $_SERVER['SHELL_VERBOSITY'] = '-1';
    try {
        return $fn();
    } finally {
        putenv('SHELL_VERBOSITY');
        unset($_ENV['SHELL_VERBOSITY'], $_SERVER['SHELL_VERBOSITY']);
    }
}
