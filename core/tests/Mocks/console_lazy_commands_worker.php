<?php

/*
 * Starts the real EvolutionCMS\Console on a stand-in for the core, with the commands of a package:
 * php console_lazy_commands_worker.php "$(echo '["EagerCommand"]' | base64)"
 */

use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

final class ConsoleTestCore extends Container
{
    public function getVersionData(string $key): string
    {
        return 'Evolution CMS';
    }

    public function getConfig(string $name = '', mixed $default = null): string
    {
        return 'https://site.test/';
    }

    public function loadDeferredProviders(): void
    {
    }

    public function runningUnitTests(): bool
    {
        return false;
    }

    public function publicPath(string $path = ''): string
    {
        return sys_get_temp_dir() . '/' . $path;
    }
}

function evo(): ConsoleTestCore
{
    return $GLOBALS['core'];
}

require_once dirname(__DIR__, 2) . '/functions/laravel.php';

#[AsCommand(name: 'lazy:hello')]
final class LazyCommand extends Command
{
    public static int $built = 0;

    protected $description = 'Says hello';

    public function __construct()
    {
        self::$built++;
        parent::__construct();
    }

    public function handle(): int
    {
        $this->line('hello from the attribute');

        return self::SUCCESS;
    }
}

final class EagerCommand extends Command
{
    protected $signature = 'eager:hello';

    public function handle(): int
    {
        $this->line('hello from the core');

        return self::SUCCESS;
    }
}

#[AsCommand(name: 'eager:hello')]
final class LazyDuplicateCommand extends Command
{
}

#[AsCommand(name: 'pkg:hello', aliases: ['eager:hello', 'p:hello'])]
final class AliasCommand extends Command
{
    protected $signature = 'pkg:hello {user?}';
}

#[AsCommand(name: 'pkg:hello', aliases: ['list', 'help'])]
final class BuiltInAliasCommand extends Command
{
}

#[AsCommand(name: 'list')]
final class BuiltInNameCommand extends Command
{
}

/** Its property replaces the alias of the attribute, and may not take the name of another command either. */
#[AsCommand(name: 'property:hello', aliases: ['replaced:hello'])]
final class PropertyCommand extends Command
{
    protected $aliases = ['own:hello', 'eager:hello', 'list'];

    protected $hidden = true;

    public function handle(): int
    {
        return 3;
    }
}

/** Hidden only once it is built, which the console does not wait for. */
#[AsCommand(name: 'configured:hello')]
final class ConfiguredCommand extends Command
{
    protected function configure(): void
    {
        $this->setHidden(true)->setAliases(['late-alias:hello']);
    }

    public function handle(): int
    {
        return 4;
    }
}

#[AsCommand(name: 'attribute:hello')]
#[Illuminate\Console\Attributes\Aliases(['thirteen:hello'])]
final class AliasesAttributeCommand extends Command
{
    public function handle(): int
    {
        return 6;
    }
}

#[AsCommand(name: 'broken:hello', description: 'Cannot be built')]
final class BrokenCommand extends Command
{
    public function __construct(NoSuchService $service)
    {
        parent::__construct();
    }
}

#[AsCommand(name: 'hidden:hello', hidden: true)]
final class HiddenCommand extends Command
{
}

#[AsCommand(name: 'secret:hello', hidden: true)]
final class SecondHiddenCommand extends Command
{
}

#[AsCommand(name: 'greedy:hello', aliases: ['lazy:hello'])]
final class GreedyCommand extends Command
{
}

#[AsCommand(name: 'disabled:hello')]
final class DisabledCommand extends Command
{
    public function isEnabled(): bool
    {
        return false;
    }
}

/** A property that needs a package which is not installed must not matter until the command runs. */
#[AsCommand(name: 'driver:hello')]
final class MissingDriverCommand extends Command
{
    protected $driver = MissingDriver::DEFAULT;

    protected $description = MissingDriver::DESCRIPTION;
}

#[AsCommand(name: 'typo:hello', aliases: ['typo::hello'])]
final class InvalidAliasCommand extends Command
{
}

/** Asks for another command, which needs the application. */
#[AsCommand(name: 'asking:hello')]
final class AskingCommand extends Command
{
    public function isEnabled(): bool
    {
        return $this->getApplication()->has('help');
    }
}

/** Its object goes by another name than its attribute says. */
#[AsCommand(name: 'other:hello')]
final class RenamedCommand extends Command
{
    protected $signature = 'eager:hello';
}

#[AsCommand(name: '0')]
final class NoNameCommand extends Command
{
}

#[AsCommand(name: 'late:hello')]
final class LateCommand extends Command
{
    public function handle(): int
    {
        return 5;
    }
}

$core = new ConsoleTestCore();
Container::setInstance($core);
$core->instance('config', new Illuminate\Config\Repository());

// as ServiceProvider::commands() does; "new X" stands for a command handed over as an object
$commands = array_map(
    static fn (string $class) => str_starts_with($class, 'new ') ? new (substr($class, 4))() : $class,
    json_decode(base64_decode($argv[1]), true)
);
Artisan::starting(static fn (Artisan $artisan) => $artisan->resolveCommands($commands));
// a package may bring a loader of its own
in_array('loader:hello', $argv, true) && Artisan::starting(static fn (Artisan $artisan) => $artisan->setCommandLoader(new FactoryCommandLoader([
    'loader:hello' => static fn () => (new SymfonyCommand('loader:hello'))->setCode(static fn () => 7),
    'p:hello' => static fn () => throw new LogicException('built too early'),
])));
LazyCommand::$built = 0;
$console = new EvolutionCMS\Console($core, new Dispatcher($core), 'test');

// after the start resolve() is Laravel's own again, loader included
if (in_array('late:hello', $argv, true)) {
    $console->resolve(LateCommand::class);
    $console->setContainerCommandLoader();
}

$run = static function (array $input) use ($console): array {
    $output = new BufferedOutput();
    try {
        return [$console->run(new ArrayInput($input), $output), trim($output->fetch())];
    } catch (Throwable $e) {
        return [$e::class, $e->getMessage()];
    }
};

foreach (array_slice($argv, 2) as $name) {
    $result['run'][$name] = $run(['command' => $name]);
}
[$status, $list] = $run(['command' => 'list', '--raw' => true]);
$run(['command' => 'list']);
$built = LazyCommand::$built;
$result = ($result ?? []) + ['list' => $status, 'commands' => [], 'built' => $built];
$result['json'] = $run(['command' => 'list', '--format' => 'json'])[0];
foreach (explode("\n", $list) as $line) {
    if (preg_match('/^(\S+:hello)\s*(.*)$/', trim($line), $m)) {
        $result['commands'][$m[1]] = $m[2];
    }
}
$result['builtByJson'] = LazyCommand::$built - $built;
$result['builtIn'] = array_map(static fn (string $name) => $console->get($name)::class, ['list', 'help']);
$result['eager'] = $console->has('eager:hello') ? $console->get('eager:hello')::class : null;
echo json_encode($result);
