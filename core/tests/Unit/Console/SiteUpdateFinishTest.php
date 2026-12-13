<?php

use EvolutionCMS\Console\SiteUpdateCommand;
use Illuminate\Console\OutputStyle;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

if (!defined('EVO_CORE_PATH')) {
    define('EVO_CORE_PATH', dirname(__DIR__, 3) . '/');
}

/*
 * After Composer has replaced core/vendor, the process that runs make:site still holds the old
 * code. From 3.5 to 3.6 the update seeders then loaded a class of the new Laravel that needs one
 * only the new autoloader knows, and the update died with a fatal error, install/ left behind.
 * The new code finishes the update in a process of its own ("make:site finish").
 */

/** A make:site whose new code is the given source, and whose "make:site finish" child answers as given. */
function finishCommand(string $newSource, int $exitCode, array $output): SiteUpdateCommand
{
    $file = tempnam(sys_get_temp_dir(), 'evo-finish-');
    file_put_contents($file, $newSource);

    return new class($file, $exitCode, $output) extends SiteUpdateCommand {
        public array $commands = [];
        public array $verbosityOfCommands = [];
        public array $lines = [];
        public int $stepsHere = 0;

        public function __construct(private string $file, private int $exitCode, private array $answer)
        {
            parent::__construct();
        }

        public function __destruct()
        {
            @unlink($this->file);
        }

        protected function newSiteUpdateCommandFile(): string
        {
            return $this->file;
        }

        protected function execCoreShellCommand(string $command, ?array &$output = null): int
        {
            $this->commands[] = $command;
            $this->verbosityOfCommands[] = getenv('SHELL_VERBOSITY');
            $output = $this->answer;

            return $this->exitCode;
        }

        protected function runFinishSteps(): void
        {
            $this->stepsHere++;
        }

        public function line($string, $style = null, $verbosity = null)
        {
            $this->lines[] = (string) $string;
        }

        public function error($string, $verbosity = null)
        {
            $this->lines[] = 'ERROR ' . $string;
        }
    };
}

function finishInvoke(SiteUpdateCommand $command): bool
{
    return (new ReflectionMethod($command, 'finishWithNewCode'))->invoke($command);
}

const FINISHING_SOURCE = "class SiteUpdateCommand extends Command\n{\n    switch (\$action) {\n        case 'update':\n        case 'finish':\n    }\n}";
const LEGACY_SOURCE = "class SiteUpdateCommand extends Command\n{\n    switch (\$action) {\n        case 'pizdato':\n        case 'update':\n    }\n}";

test('the new code finishes the update in its own process', function () {
    $command = finishCommand(FINISHING_SOURCE, 0, ['Finish the update with the new code', 'Run Core Migrations', 'Apply update seeders', 'Remove Install Directory']);

    expect(finishInvoke($command))->toBeTrue()
        ->and($command->commands)->toHaveCount(1)
        ->and($command->commands[0])->toEndWith(' artisan make:site finish --no-ansi')
        ->and($command->stepsHere)->toBe(0)
        // The live updater moves its progress on these lines, so they are passed on.
        ->and($command->lines)->toContain('Run Core Migrations')
        ->and($command->lines)->toContain('Remove Install Directory');
});

test('a release whose make:site has no finish ends its update here, as before', function () {
    $command = finishCommand(LEGACY_SOURCE, 1, []);

    expect(finishInvoke($command))->toBeTrue()
        ->and($command->commands)->toBe([])
        ->and($command->stepsHere)->toBe(1);
});

test('a new code that fails before it announces itself is reported as not started, not replaced by the old one', function (int $exitCode, array $answer) {
    $command = finishCommand(FINISHING_SOURCE, $exitCode, $answer);

    expect(finishInvoke($command))->toBeFalse()
        ->and($command->stepsHere)->toBe(0)
        ->and($command->lines)->toContain(...$answer)
        ->and(implode("\n", $command->lines))->toContain('ERROR The new code did not start to finish the update (exit code ' . $exitCode
            . '): none of its migrations, update seeders or cache steps ran. Run "php artisan make:site finish"');
})->with([
    'a fatal error while artisan boots' => [255, ['PHP Fatal error:  Uncaught Error: Class "Foo" not found in core/src/Bar.php:12']],
    'an answer without the marker' => [0, ['Command "make:site" is not defined.']],
]);

test('a failure of the new code after it announced itself is reported with how far it got, not repeated', function () {
    $command = finishCommand(FINISHING_SOURCE, 1, ['Finish the update with the new code', 'Run Core Migrations', 'SQLSTATE[HY000]: General error']);

    expect(finishInvoke($command))->toBeFalse()
        ->and($command->stepsHere)->toBe(0)
        ->and($command->lines)->toContain('SQLSTATE[HY000]: General error')
        ->and(implode("\n", $command->lines))->toContain('ERROR The new code stopped while it finished the update (exit code 1):'
            . ' it stopped at the last step shown above; the steps before it ran, the steps after it did not.');
});

test('the new code finishes without the quiet verbosity of the update that hands over', function () {
    // "schedule:run -q" gives SHELL_VERBOSITY=-1 to make:site update: its finish would print nothing of how far it got.
    $command = finishCommand(FINISHING_SOURCE, 0, ['Finish the update with the new code', 'Run Core Migrations']);

    $finished = evoUnderQuietArtisan(fn () => [finishInvoke($command), getenv('SHELL_VERBOSITY')]);

    expect($finished)->toBe([true, '-1'])
        ->and($command->verbosityOfCommands)->toBe([false]);
});

test('without an inherited verbosity the new code finishes with none', function () {
    $command = finishCommand(FINISHING_SOURCE, 0, ['Finish the update with the new code']);

    expect(finishInvoke($command))->toBeTrue()
        ->and($command->verbosityOfCommands)->toBe([false])
        ->and(getenv('SHELL_VERBOSITY'))->toBeFalse();
});

test('a make:site that cannot be read is a failure, and the old code runs nothing', function (string $case) {
    $command = finishCommand('', 1, []);
    $file = (new ReflectionMethod($command, 'newSiteUpdateCommandFile'))->invoke($command);
    unlink($file);
    if ($case === 'unreadable') {
        // A folder in its place: no read gives contents, as root or not.
        mkdir($file);
    } elseif ($case === 'truncated') {
        file_put_contents($file, "<?php\nnamespace EvolutionCMS\\Console;\n");
    }

    try {
        expect(finishInvoke($command))->toBeFalse()
            ->and($command->stepsHere)->toBe(0)
            ->and($command->commands)->toBe([])
            ->and(implode("\n", $command->lines))->toContain('ERROR Could not read ' . $file);
    } finally {
        if (is_dir($file)) {
            rmdir($file);
        }
    }
})->with(['missing', 'unreadable', 'truncated']);

test('this make:site has finish, so a later update recognises it', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');

    expect($source)->toContain('class SiteUpdateCommand')
        ->and($source)->toContain("case 'finish':");
});

test('make:site finish announces itself before any step and runs every step after Composer', function () {
    $source = (string) file_get_contents(dirname(__DIR__, 3) . '/src/Console/SiteUpdateCommand.php');
    $case = substr($source, strpos($source, "case 'finish':"));
    $case = substr($case, 0, strpos($case, 'return self::SUCCESS;'));
    $steps = substr($source, strpos($source, 'protected function runFinishSteps('));
    $steps = substr($steps, 0, strpos($steps, "\n    }\n"));
    $update = substr($source, strpos($source, 'protected function applyUpdate()'));
    $update = substr($update, 0, strpos($update, "\n    }\n"));

    expect(strpos($case, '$this->line(self::FINISH_MARKER, null, \'quiet\');'))->toBeLessThan(strpos($case, '$this->runFinishSteps();'))
        ->and($steps)->toContain('$this->runCoreMigrations();')
        ->and($steps)->toContain('$this->runUpdateSeeders();')
        ->and($steps)->toContain('$this->clearCompiledViews();')
        ->and($steps)->toContain('$this->updateBundledExtrasModule();')
        ->and($steps)->toContain('$this->syncSettingsVersion();')
        ->and($steps)->toContain("self::rmdirs(EVO_BASE_PATH . 'install');")
        // last: a step that fails leaves the sessions alone
        ->and(trim(substr($steps, strrpos($steps, '$this->'))))->toBe('$this->updateInstallTime();')
        // Nothing of it runs in the updating process any more, except for a release without finish.
        ->and($update)->not->toContain('$this->runCoreMigrations();')
        ->and($update)->not->toContain('$this->runUpdateSeeders();')
        ->and(strpos($update, '$applied = $this->withRollback('))->toBeLessThan(strpos($update, '$this->finishWithNewCode()'));
});

test('make:site finish announces itself also when it runs quietly', function () {
    // "schedule:run -q" starts the worker with SHELL_VERBOSITY=-1, and make:site update hands it on to this process.
    $command = new class extends SiteUpdateCommand {
        public int $steps = 0;

        protected function runFinishSteps(): void
        {
            $this->steps++;
        }
    };
    $input = new ArrayInput(['command_site' => 'finish'], $command->getDefinition());
    $buffer = new BufferedOutput(OutputInterface::VERBOSITY_QUIET);
    $command->setInput($input);
    $command->setOutput(new OutputStyle($input, $buffer));

    expect($command->handle())->toBe(0)
        ->and($buffer->fetch())->toBe('Finish the update with the new code' . PHP_EOL)
        ->and($command->steps)->toBe(1);
});

/** "make:site update" up to the hand-over, writing to a real Symfony output at the given verbosity. */
function updateUpToFinish(int $exitCode, array $answer, int $verbosity, ?BufferedOutput &$buffer = null): int
{
    $file = tempnam(sys_get_temp_dir(), 'evo-finish-');
    file_put_contents($file, FINISHING_SOURCE);
    $command = new class($file, $exitCode, $answer) extends SiteUpdateCommand {
        public function __construct(private string $file, private int $exitCode, private array $answer)
        {
            parent::__construct();
        }

        protected function newSiteUpdateCommandFile(): string
        {
            return $this->file;
        }

        protected function execCoreShellCommand(string $command, ?array &$output = null): int
        {
            $output = $this->answer;

            return $this->exitCode;
        }

        // The download and the new files are in place; what is left is the hand-over.
        protected function applyUpdate()
        {
            return $this->finishWithNewCode();
        }
    };
    $input = new ArrayInput(['command_site' => 'update'], $command->getDefinition());
    $buffer = new BufferedOutput($verbosity);
    $command->setInput($input);
    $command->setOutput(new OutputStyle($input, $buffer));

    try {
        return $command->handle();
    } finally {
        @unlink($file);
    }
}

test('a quiet update whose new code fails shows the last step and why', function () {
    // "make:site update -q", or a scheduler's quiet verbosity inherited by it.
    $exitCode = updateUpToFinish(1, ['Finish the update with the new code', 'Run Core Migrations', 'SQLSTATE[HY000]: General error'], OutputInterface::VERBOSITY_QUIET, $buffer);
    $output = $buffer->fetch();

    expect($exitCode)->toBe(1)
        ->and($output)->toContain("Run Core Migrations\nSQLSTATE[HY000]: General error\n")
        ->and($output)->toContain('The new code stopped while it finished the update (exit code 1): it stopped at the last step shown above');
});

test('a quiet update whose new code does not start says so', function () {
    $exitCode = updateUpToFinish(255, ['PHP Fatal error:  Uncaught Error: Class "Foo" not found'], OutputInterface::VERBOSITY_QUIET, $buffer);
    $output = $buffer->fetch();

    expect($exitCode)->toBe(1)
        ->and($output)->toContain('PHP Fatal error:  Uncaught Error: Class "Foo" not found')
        ->and($output)->toContain('The new code did not start to finish the update (exit code 255)');
});

test('a quiet update whose new code finishes stays quiet', function () {
    $exitCode = updateUpToFinish(0, ['Finish the update with the new code', 'Run Core Migrations'], OutputInterface::VERBOSITY_QUIET, $buffer);

    expect($exitCode)->toBe(0)
        ->and($buffer->fetch())->toBe('');
});

test('an update at normal verbosity shows the steps of the new code', function () {
    $exitCode = updateUpToFinish(0, ['Finish the update with the new code', 'Run Core Migrations'], OutputInterface::VERBOSITY_NORMAL, $buffer);

    expect($exitCode)->toBe(0)
        ->and($buffer->fetch())->toBe("Finish the update with the new code\nRun Core Migrations\n");
});
