<?php namespace EvolutionCMS;

use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Console\Events;
use Illuminate\Http\Request;
use Symfony\Component\Console\Application as SymfonyApplication;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\Command\LazyCommand;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;

class Console extends Artisan
{
    /** @var list<SymfonyCommand|class-string<SymfonyCommand>>|null named by #[AsCommand], not added yet; null once started */
    private ?array $lazyCommands = [];

    /** @var list<SymfonyCommand> */
    private array $addedCommands = [];

    /** @var list<string> names a command loader of a package answers to */
    private array $loaderNames = [];

    /**
     * {@inheritDoc}
     */
    public function __construct(Container $laravel, Dispatcher $events, $version)
    {
        SymfonyApplication::__construct($laravel->getVersionData('branch'), $version);
        $this->laravel = $laravel;
        $this->events = $events;
        $this->setAutoExit(false);
        $this->setCatchExceptions(false);
        $this->SetRequestForConsole();
        $this->events->dispatch(new Events\ArtisanStarting($this));

        $laravel->loadDeferredProviders();

        // Every provider has booted, so every publish target is known: the folders packages publish into stay
        // out of the site's repository (make:site, the installers and vendor:publish all run through here).
        Support\PackageAssetFolders::ignore(\Illuminate\Support\ServiceProvider::pathsToPublish(), public_path('assets'));

        parent::bootstrap();
        $this->addLazyCommands();
    }

    /**
     * Laravel only notes down a command named by #[AsCommand], for a loader its kernel sets. That loader builds
     * every command for "artisan list", so one that cannot be built breaks the list, and an alias of a package
     * can take the name of a core command. Such commands are kept here for addLazyCommands() instead.
     *
     * {@inheritDoc}
     */
    public function resolve($command)
    {
        if ($this->lazyCommands !== null && is_subclass_of($command, SymfonyCommand::class)
            && (new \ReflectionClass($command))->getAttributes(AsCommand::class) !== []) {
            $this->lazyCommands[] = $command;

            return null;
        }

        return parent::resolve($command);
    }

    /**
     * {@inheritDoc}
     */
    public function setCommandLoader(CommandLoaderInterface $commandLoader): void
    {
        $this->loaderNames = $commandLoader->getNames();
        parent::setCommandLoader($commandLoader);
    }

    /**
     * {@inheritDoc}
     */
    protected function addToParent($command)
    {
        $added = parent::addToParent($command);
        if ($added !== null) {
            $this->addedCommands[] = $added;
        }

        return $added;
    }

    /**
     * Add the commands named by #[AsCommand] under the names that are still free: their own names first, then
     * the aliases, so that an alias never takes the name of another command.
     *
     * Only what the class states is known without building it: attributes and property defaults. Aliases and
     * hiding set in configure() or a constructor do not count.
     */
    private function addLazyCommands(): void
    {
        $taken = array_fill_keys($this->loaderNames, true);
        // Symfony adds "list" and "help" together with the first command, which may be one of those below
        foreach ([...$this->getDefaultCommands(), ...$this->addedCommands] as $added) {
            $taken += array_fill_keys([$added->getName(), ...$added->getAliases()], true);
        }

        $commands = [];
        foreach ($this->lazyCommands as $command) {
            $attribute = (new \ReflectionClass($command))->getAttributes(AsCommand::class)[0]->newInstance();
            // "name|alias"; an empty first name marks a hidden command
            $names = explode('|', $attribute->name);
            $hidden = $names[0] === '';
            $names = array_values(array_filter($names));
            $name = is_string($command) ? $names[0] ?? '' : (string) $command->getName();
            if ($name !== '' && !isset($commands[$name]) && !isset($taken[$name])) {
                $commands[$name] = [$command, array_slice($names, 1), $attribute->description, $hidden];
            }
        }
        $this->lazyCommands = null;
        $taken += array_fill_keys(array_keys($commands), true);

        foreach ($commands as $name => [$command, $aliases, $description, $hidden]) {
            try {
                $aliases = is_string($command) ? $this->lazyAliases(new \ReflectionClass($command)) ?? $aliases : $command->getAliases();
                $aliases = array_filter($aliases, static fn (string $alias): bool => !isset($taken[$alias]));
                $this->addCommand(is_string($command)
                    ? $this->lazyCommand($command, (string) $name, $aliases, $description, $hidden)
                    : $command->setAliases($aliases));
                $taken += array_fill_keys($aliases, true);
            } catch (\Throwable $exception) {
                // e.g. an invalid alias: the other commands must still start
                error_log(sprintf('[EvolutionCMS] Skipped console command "%s": %s', $name, $exception->getMessage()));
            }
        }
    }

    /**
     * @param class-string<SymfonyCommand> $class
     * @param string[] $aliases
     */
    private function lazyCommand(string $class, string $name, array $aliases, ?string $description, bool $hidden): LazyCommand
    {
        $reflection = new \ReflectionClass($class);

        return new LazyCommand(
            $name,
            $aliases,
            $description ?? $this->lazyDescription($reflection),
            $hidden || $this->isLazyHidden($reflection),
            fn (): SymfonyCommand => $this->buildLazyCommand($class),
            // null asks the command itself, which builds it: only for one that has an answer of its own
            $reflection->getMethod('isEnabled')->getDeclaringClass()->getName() === SymfonyCommand::class ? true : null
        );
    }

    /**
     * A command that cannot be built says so when it is run; lists and help of the others go on without it.
     */
    private function buildLazyCommand(string $class): SymfonyCommand
    {
        try {
            $command = $this->laravel->make($class);
        } catch (\Throwable $exception) {
            $command = new SymfonyCommand('unavailable');
            $command->ignoreValidationErrors();

            return $command->setCode(static fn (): int => throw $exception);
        }

        if ($command instanceof Command) {
            $command->setLaravel($this->laravel);
        }

        return $command;
    }

    /**
     * @return string[]|null aliases that replace those of #[AsCommand], as in the constructor of Laravel's command
     */
    private function lazyAliases(\ReflectionClass $class): ?array
    {
        if (!$class->isSubclassOf(Command::class)) {
            return null;
        }
        // #[Aliases] and #[Signature] exist since Laravel 13
        foreach (['Aliases', 'Signature'] as $name) {
            $attribute = $class->getAttributes('Illuminate\Console\Attributes\\' . $name)[0] ?? null;
            $aliases = $attribute?->newInstance()->aliases;
            if ($aliases !== null) {
                return $aliases;
            }
        }
        $aliases = $this->defaultOf($class, 'aliases');

        return $aliases === null ? null : (array) $aliases;
    }

    private function lazyDescription(\ReflectionClass $class): string
    {
        // #[Description] and #[Hidden] exist since Laravel 13
        $attribute = $class->getAttributes('Illuminate\Console\Attributes\Description')[0] ?? null;

        return (string) ($attribute?->newInstance()->description ?? $this->defaultOf($class, 'description'));
    }

    private function isLazyHidden(\ReflectionClass $class): bool
    {
        return $class->getAttributes('Illuminate\Console\Attributes\Hidden') !== [] || $this->defaultOf($class, 'hidden') === true;
    }

    private function defaultOf(\ReflectionClass $class, string $property): mixed
    {
        try {
            return $class->hasProperty($property) ? $class->getProperty($property)->getDefaultValue() : null;
        } catch (\Throwable) {
            // a constant of a package that is not installed
            return null;
        }
    }

    /**
     * @{inheritDoc}
     */
    protected function getDefaultInputDefinition(): \Symfony\Component\Console\Input\InputDefinition
    {
        return SymfonyApplication::getDefaultInputDefinition();
    }

    private function SetRequestForConsole()
    {
        $uri = evo()->getConfig('site_url', '');

        $components = parse_url($uri);

        $server = $_SERVER;

        if (isset($components['path'])) {
            $server = array_merge($server, [
                'SCRIPT_FILENAME' => $components['path'],
                'SCRIPT_NAME' => $components['path'],
            ]);
        }

        evo()->instance('request', Request::create(
            $uri, 'GET', [], [], [], $server
        ));
    }
}
