<?php namespace EvolutionCMS\Console\Packages;


use Composer\Console\Application;
use EvolutionCMS\Services\CustomComposerPackages;
use EvolutionCMS\Support\ComposerRemedy;
use EvolutionCMS\Support\VulnerablePhp;
use EvolutionCMS\Traits\RunsComposerShell;
use ExecWithFallback\ExecWithFallback;
use Illuminate\Console\Command;
use \EvolutionCMS;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

class InstallPackageRequireCommand extends Command
{
    use RunsComposerShell;

    /**
     * Composer release that introduced `update --minimal-changes`.
     */
    public const MINIMAL_CHANGES_SINCE = CustomComposerPackages::MINIMAL_CHANGES_SINCE;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'package:installrequire {key} {value} {composer_run=1} {--no-dev : Skip installing packages listed in require-dev} {--optimize-autoloader : Optimize Composer autoload files after update} {--keep-dependencies : Leave installed dependencies as they are, so a package from a local artifact repository installs without network access} {--replace=* : Remove this package from the custom requirements in the same update, for one the new package conflicts with} {--with-all-dependencies : Let Composer change locked packages of the site and the core as far as the package needs} {--report-remedy : Print what would make a refused install possible as JSON for the system task}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install composer package';

    /**
     * Custom composer.json
     * @var string
     */
    protected $composer = EVO_CORE_PATH . 'custom/composer.json';

    /**
     * Lock file Composer rewrites during the update.
     * @var string
     */
    protected $composerLock = EVO_CORE_PATH . 'composer.lock';

    /**
     * Where Composer notes how it installed core/vendor.
     * @var string
     */
    protected $installedJson = EVO_CORE_PATH . 'vendor/composer/installed.json';

    /**
     * Whether core/vendor held the dev dependencies before this command ran; null when unknown.
     * @var bool|null
     */
    protected $devDependenciesInstalled = null;

    /**
     * Packages touched by updateArray(); scopes the composer update to them.
     * @var array<int,string>
     */
    protected $affectedPackages = [];

    /**
     * Resolved by composerProcessCommand(); false until it has been asked.
     * @var string|null|false
     */
    protected $composerProcessCommand = false;

    /**
     * Output of the last Composer process.
     * @var string
     */
    protected $composerOutput = '';

    /**
     * Packages removed from the custom requirements together with this install (--replace).
     * @var array<int,string>
     */
    protected $replacedPackages = [];

    /**
     * Whether Composer may change every locked package (--with-all-dependencies).
     * @var bool
     */
    protected $allDependencies = false;

    /**
     * Why findRemedy() has nothing to offer, when that helps to go on.
     * @var string
     */
    protected $remedyNotice = '';

    /**
     * @var array
     */
    public $composerArray = [
        'name' => 'evolutioncms/custom',
        'require' => [],
        'autoload' => [
            'psr-4' => []
        ]];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $composerExisted = file_exists($this->composer);
        $originalComposerContents = $composerExisted ? file_get_contents($this->composer) : null;
        $originalLockContents = is_file($this->composerLock) ? file_get_contents($this->composerLock) : null;
        $this->devDependenciesInstalled = $this->readDevDependenciesInstalled();

        $this->allDependencies = $this->commandOptionEnabled('with-all-dependencies');

        $this->checkFile();
        if ($this->updateArray() === false) {
            return self::FAILURE;
        }
        $this->putComposer();
        if ($this->argument('composer_run') == 1) {
            $refusal = $this->consentedUpdateRefusal();
            if ($refusal !== '') {
                $remedy = $this->findRemedy($this->composerOutput);
                $this->restoreComposerState($composerExisted, $originalComposerContents);
                $this->error($refusal);
                $this->reportRemedy($remedy);

                return self::FAILURE;
            }

            $exitCode = (int) $this->runComposer();
            // While custom/composer.json still holds the new requirement: the dry runs need it.
            $remedy = $exitCode !== 0 ? $this->findRemedy($this->composerOutput) : null;
            if ($exitCode === 0 && !$this->applicationBoots()) {
                $this->error('The site no longer boots after the Composer update.');
                $exitCode = self::FAILURE;
            }

            if ($exitCode !== 0) {
                $this->restoreComposerState($composerExisted, $originalComposerContents);
                $this->rollbackVendor($originalLockContents);
                $this->reportRemedy($remedy);
            } else {
                // The installers restore these versions after the next update.
                $packages = new CustomComposerPackages(EVO_CORE_PATH);
                $packages->recordInstalled(array_keys($packages->constraints()));
            }

            return $exitCode;
        }

        return self::SUCCESS;
    }

    public function checkFile()
    {
        if (file_exists($this->composer)) {
            $composerData = file_get_contents($this->composer);
            $this->composerArray = json_decode($composerData, true);
        }
    }

    public function updateArray()
    {
        $this->composerArray['require'][$this->argument('key')] = $this->argument('value');
        $this->affectedPackages[] = (string) $this->argument('key');

        foreach ($this->hasCommandOption('replace') ? (array) $this->option('replace') : [] as $package) {
            $package = strtolower(trim((string) $package));
            if (!CustomComposerPackages::isPackageName($package) || $package === strtolower((string) $this->argument('key'))) {
                $this->error('Not a package that can be replaced: ' . $package);
                return false;
            }
            $this->replacedPackages[] = $package;
        }

        foreach ($this->replacedPackages as $package) {
            $required = $this->customRequirementKey($package);
            if ($required === null) {
                // Removed since the install was offered: nothing left to replace.
                $this->warn('Package requirement not found, nothing to replace: ' . $package);
                continue;
            }
            unset($this->composerArray['require'][$required]);
            $this->affectedPackages[] = $package;
            $this->info('Removed package requirement: ' . $required);
        }
    }

    /**
     * The key a package has in "require" of custom/composer.json, whatever its letter case.
     */
    protected function customRequirementKey(string $package): ?string
    {
        foreach (array_keys((array) ($this->composerArray['require'] ?? [])) as $key) {
            if (strtolower(trim((string) $key)) === $package) {
                return (string) $key;
            }
        }

        return null;
    }

    public function putComposer()
    {
        file_put_contents($this->composer, json_encode($this->composerArray, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }

    /**
     * Run Composer update for the modified custom package requirements.
     *
     * Composer runs as a separate process whenever PHP may start one. Run inside this process,
     * it replaces the vendor files this very process is loading classes from, and a class loaded
     * lazily halfway through the update (symfony/finder, say) is already gone: every remaining
     * operation fails and the site is left without a working vendor directory. The in-process
     * run is kept only for hosts that disable exec(), proc_open(), popen() and passthru() alike.
     *
     * @return int Composer process exit code.
     */
    public function runComposer()
    {
        putenv('COMPOSER_HOME=' . EVO_CORE_PATH . 'composer');

        $composerCommand = $this->composerProcessCommand();
        if ($composerCommand === null) {
            $this->warn('No way to start a process is enabled; running Composer inside the current process.');

            return $this->runComposerInProcess($this->buildComposerArguments(
                $this->supportsMinimalChanges(\Composer\Composer::VERSION)
            ));
        }

        $arguments = $this->buildComposerArguments(
            $this->supportsMinimalChanges($this->composerVersion($composerCommand))
        );

        return $this->runComposerProcess($composerCommand, $arguments);
    }

    /**
     * Run Composer with the given arguments in the current process.
     *
     * @since 3.5.9
     * @param array<string,mixed> $arguments
     * @return int Composer exit code.
     */
    protected function runComposerInProcess(array $arguments): int
    {
        $input = new ArrayInput($arguments);
        $application = new Application();
        $application->setAutoExit(false);
        $originalCwd = function_exists('getcwd') ? getcwd() : false;

        if (is_string($originalCwd) && $originalCwd !== '') {
            chdir(EVO_CORE_PATH);
        }

        try {
            return (int) $application->run($input);
        } finally {
            if (is_string($originalCwd) && $originalCwd !== '') {
                chdir($originalCwd);
            }
        }
    }

    /**
     * Run Composer with the given arguments as a separate process.
     *
     * @since 3.5.9
     * @param string $composerCommand Composer command safe for shell usage.
     * @param array<string,mixed> $arguments
     * @return int Composer exit code.
     */
    protected function runComposerProcess(string $composerCommand, array $arguments): int
    {
        $output = [];
        $exitCode = $this->execCoreShellCommand(
            $composerCommand . ' ' . $this->buildComposerShellArguments($arguments),
            $output
        );
        $this->composerOutput = implode("\n", $output);

        foreach ($output as $line) {
            $this->line((string) $line);
        }

        return $exitCode;
    }

    /**
     * Why an update an administrator allowed more for (--replace, --with-all-dependencies) may still not run.
     *
     * It reaches further than a plain install, so it may touch the packages the Composer of
     * core/vendor runs on.
     *
     * @since 3.5.14
     * @return string '' when it may run.
     */
    protected function consentedUpdateRefusal(): string
    {
        if (!$this->allDependencies && $this->replacedPackages === []) {
            return '';
        }

        putenv('COMPOSER_HOME=' . EVO_CORE_PATH . 'composer');
        $composerCommand = $this->composerProcessCommand();
        if ($composerCommand === null) {
            return ($this->allDependencies ? '--with-all-dependencies' : '--replace') . ' needs a separate Composer process, and PHP may not start one here.';
        }
        if (!(new CustomComposerPackages(EVO_CORE_PATH))->isBundledComposer($composerCommand)) {
            return '';
        }

        [$exitCode, $output] = $this->dryRunComposer($composerCommand, $this->buildComposerArguments(
            $this->supportsMinimalChanges($this->composerVersion($composerCommand))
        ));
        if ($exitCode !== 0) {
            // Nothing shows that the update would spare the packages this Composer runs on.
            $this->composerOutput = $output;
            $this->line($output);

            return 'The Composer dry run failed, so nothing was changed.';
        }
        $runtime = $this->bundledRuntimeChanges($composerCommand, $output);

        return $runtime !== [] ? $this->runtimeRefusal($runtime) : '';
    }

    /**
     * Ask Composer what an update would do, without printing its answer.
     *
     * @since 3.5.14
     * @param string $composerCommand Composer command safe for shell usage.
     * @param array<string,mixed> $arguments From buildComposerArguments().
     * @return array{0: int, 1: string} Exit code and output.
     */
    protected function dryRunComposer(string $composerCommand, array $arguments): array
    {
        $output = [];
        $exitCode = $this->execCoreShellCommand(
            $composerCommand . ' ' . $this->buildComposerShellArguments($arguments + ['--dry-run' => true, '--no-scripts' => true]),
            $output
        );

        return [$exitCode, implode("\n", $output)];
    }

    /**
     * Work out what an administrator could allow so that a refused update goes through.
     *
     * Every step is checked with a dry run, so only a remedy that works is offered. A
     * conflicting package is given up only when no version of it can stay beside the new one.
     *
     * @since 3.5.14
     * @param string $output Output of the refused update.
     * @return array{replace: list<string>, all_dependencies: bool, changes: list<array>}|null
     */
    protected function findRemedy(string $output): ?array
    {
        if (!$this->hasCommandOption('replace') || !ComposerRemedy::unresolvable($output)
            || VulnerablePhp::fromComposerOutput($output) !== null) {
            return null;
        }

        $composerCommand = $this->composerProcessCommand();
        if ($composerCommand === null) {
            return null;
        }

        $target = strtolower((string) $this->argument('key'));
        $packages = new CustomComposerPackages(EVO_CORE_PATH);
        $granted = [$this->composerArray, $this->affectedPackages, $this->allDependencies];
        $minimalChanges = $this->supportsMinimalChanges($this->composerVersion($composerCommand));
        $dryRun = function () use ($composerCommand, $minimalChanges): array {
            $this->putComposer();

            return $this->dryRunComposer($composerCommand, $this->buildComposerArguments($minimalChanges));
        };
        $replace = $this->replacedPackages;
        $candidates = [];

        try {
            // A solved conflict can uncover the next one; a site with more of them needs a person to look.
            for ($step = 0; $step < 5; $step++) {
                $conflicting = null;
                foreach (ComposerRemedy::conflictingPackages($output) as $package) {
                    if ($package !== $target && $this->customRequirementKey($package) !== null && !$packages->isCoreRequirement($package)) {
                        $conflicting = $package;
                        break;
                    }
                }

                if ($conflicting !== null) {
                    $key = (string) $this->customRequirementKey($conflicting);
                    unset($this->composerArray['require'][$key]);
                    $this->affectedPackages[] = $conflicting;
                    $candidates[$conflicting] = $key;
                    $replace[] = $conflicting;
                } elseif (!$this->allDependencies && ComposerRemedy::asksForAllDependencies($output)) {
                    $this->allDependencies = true;
                } else {
                    return null;
                }

                [$exitCode, $output] = $dryRun();
                if ($exitCode !== 0) {
                    continue;
                }

                $runtime = $this->bundledRuntimeChanges($composerCommand, $output);
                if ($runtime !== []) {
                    $this->remedyNotice = $this->runtimeRefusal($runtime);

                    return null;
                }

                // Each on its own, with the other conflicts out of the way: they would fail this check too.
                foreach ($candidates as $package => $key) {
                    $staying = $this->versionBeside($package, $key, $dryRun);
                    if ($staying === null) {
                        continue;
                    }
                    if ($staying !== false) {
                        $this->remedyNotice = $target . ' conflicts with the installed version of ' . $package
                            . '. Install ' . ($staying !== '' ? $package . ' ' . $staying : 'another version of ' . $package) . ' first.';
                    }

                    return null;
                }

                $changes = [];
                foreach (CustomComposerPackages::operations($output, true) as $name => $operation) {
                    if ($name !== $target) {
                        $changes[] = ['name' => $name] + $operation;
                    }
                }

                return ['replace' => $replace, 'all_dependencies' => $this->allDependencies, 'changes' => $changes];
            }

            return null;
        } finally {
            [$this->composerArray, $this->affectedPackages, $this->allDependencies] = $granted;
        }
    }

    /**
     * The version of a conflicting package that could stay beside the new one.
     *
     * @since 3.5.14
     * @param string $key Its key in "require" of custom/composer.json.
     * @param callable(): array{0: int, 1: string} $dryRun
     * @return string|false|null The version ('' when unknown), null when there is none, false when Composer did not tell.
     */
    private function versionBeside(string $package, string $key, callable $dryRun): string|false|null
    {
        $state = [$this->composerArray, $this->allDependencies];
        $this->composerArray['require'][$key] = '*';
        $this->allDependencies = true;
        [$exitCode, $output] = $dryRun();
        [$this->composerArray, $this->allDependencies] = $state;

        if ($exitCode !== 0) {
            return ComposerRemedy::unresolvable($output) ? null : false;
        }
        $operation = CustomComposerPackages::operations($output, true)[$package] ?? [];

        // Removed all the same when the new package declares that it replaces this one.
        return ($operation['op'] ?? '') === 'remove' ? null : (string) ($operation['to'] ?? '');
    }

    /**
     * Say after the rollback what would make the install possible.
     *
     * @since 3.5.14
     * @param array{replace: list<string>, all_dependencies: bool, changes: list<array>}|null $remedy
     * @return void
     */
    protected function reportRemedy(?array $remedy): void
    {
        if ($remedy === null) {
            if ($this->remedyNotice !== '') {
                $this->error($this->remedyNotice);
            }

            return;
        }

        if ($this->commandOptionEnabled('report-remedy')) {
            $this->output->writeln(ComposerRemedy::encode($remedy), OutputInterface::OUTPUT_RAW);

            return;
        }

        $key = (string) $this->argument('key');
        $this->warn(ComposerRemedy::message($remedy, $key));
        foreach ($remedy['changes'] as $change) {
            $this->line('  - ' . $change['name'] . ' ' . ($change['op'] === 'remove'
                ? $change['from'] . ' would be removed'
                : ltrim($change['from'] . ' => ' . $change['to'], ' =>')));
        }
        $command = 'php artisan package:installrequire ' . $key . ' ' . escapeshellarg((string) $this->argument('value'));
        foreach ($remedy['replace'] as $package) {
            $command .= ' --replace=' . $package;
        }
        $this->line('To allow that, run: ' . $command . ($remedy['all_dependencies'] ? ' --with-all-dependencies' : ''));
    }

    /**
     * Packages an update would change under the Composer of core/vendor that runs it.
     *
     * @return list<string> Empty for a standalone Composer.
     */
    protected function bundledRuntimeChanges(string $composerCommand, string $output): array
    {
        $packages = new CustomComposerPackages(EVO_CORE_PATH);
        if (!$packages->isBundledComposer($composerCommand)) {
            return [];
        }

        return array_values(array_intersect(CustomComposerPackages::changedPackages($output), $packages->composerRuntimePackages()));
    }

    /**
     * @param list<string> $runtime From bundledRuntimeChanges().
     */
    private function runtimeRefusal(array $runtime): string
    {
        return 'Composer would replace packages the Composer of core/vendor runs on (' . implode(', ', $runtime)
            . '), which would stop it halfway. Install a standalone Composer and retry.';
    }

    /**
     * Pick the Composer to start as a separate process.
     *
     * A standalone Composer comes first: it does not load a single file from the vendor
     * directory it rewrites. The vendor copy is the last resort; as a separate process it
     * still leaves this command alive to roll back when an update breaks Composer itself.
     *
     * @since 3.5.9
     * @return string|null Composer command safe for shell usage, or null when no process can be started.
     */
    protected function composerProcessCommand(): ?string
    {
        if ($this->composerProcessCommand !== false) {
            return $this->composerProcessCommand;
        }

        $this->composerProcessCommand = null;
        if (!ExecWithFallback::anyAvailable()) {
            return null;
        }

        $this->composerProcessCommand = $this->resolveComposerBinaryCommand();
        if ($this->composerProcessCommand !== null) {
            return $this->composerProcessCommand;
        }

        $this->composerProcessCommand = $this->bundledComposerCommand();
        if ($this->composerProcessCommand !== null) {
            $this->warn('Standalone Composer not found; using the copy from the vendor directory.');
        }

        return $this->composerProcessCommand;
    }

    /**
     * Build the composer update arguments.
     *
     * The update is limited to the changed packages and their dependencies,
     * like `composer require`/`remove` do. A bare `update` would also bump every
     * core dependency, including composer/composer running this very process.
     *
     * @param bool $minimalChanges Whether the Composer that runs them knows `--minimal-changes`.
     * @return array<string,mixed>
     */
    public function buildComposerArguments(bool $minimalChanges = false): array
    {
        $arguments = ['command' => 'update'];

        $packages = array_values(array_unique(array_filter(array_map('trim', $this->affectedPackages))));
        if ($packages !== []) {
            $arguments['packages'] = $packages;
            if ($this->allDependencies) {
                $arguments['--with-all-dependencies'] = true;
            } elseif (!$this->commandOptionEnabled('keep-dependencies')) {
                $arguments['--with-dependencies'] = true;
            }
            // Dependencies shared with the rest of the site move only as far as the
            // changed package needs them to, not to their newest release.
            if ($minimalChanges) {
                $arguments['--minimal-changes'] = true;
            }
        }

        // Composer installs the dev dependencies unless told otherwise, so a vendor
        // directory installed without them would gain them (Pest, PHPStan...) here.
        if ($this->commandOptionEnabled('no-dev') || $this->devDependenciesInstalled === false) {
            $arguments['--no-dev'] = true;
        }
        if ($this->commandOptionEnabled('optimize-autoloader')) {
            $arguments['--optimize-autoloader'] = true;
        }

        return $arguments;
    }

    /**
     * Turn the arguments of buildComposerArguments() into a shell command line.
     *
     * @since 3.5.9
     * @param array<string,mixed> $arguments
     * @return string
     */
    public function buildComposerShellArguments(array $arguments): string
    {
        $parts = [escapeshellarg((string) ($arguments['command'] ?? 'update'))];

        foreach ((array) ($arguments['packages'] ?? []) as $package) {
            $parts[] = escapeshellarg((string) $package);
        }

        foreach ($arguments as $key => $value) {
            if (is_string($key) && str_starts_with($key, '--') && $value === true) {
                $parts[] = $key;
            }
        }

        $parts[] = '--no-interaction';
        $parts[] = '--no-ansi';

        return implode(' ', $parts);
    }

    /**
     * Whether a Composer version knows `update --minimal-changes`.
     *
     * @since 3.5.9
     * @param string|null $version Composer version, null when unknown.
     * @return bool
     */
    public function supportsMinimalChanges(?string $version): bool
    {
        return $version !== null && version_compare($version, self::MINIMAL_CHANGES_SINCE, '>=');
    }

    /**
     * Check that the site still boots after an update, in a fresh process.
     *
     * This process keeps the classes it loaded before the update, so only a new
     * process can tell whether the rewritten vendor directory still works. Without
     * a way to start one there is nothing to check with, and the update stands.
     *
     * @since 3.5.9
     * @return bool
     */
    protected function applicationBoots(): bool
    {
        if (!ExecWithFallback::anyAvailable()) {
            return true;
        }

        $output = [];
        $exitCode = $this->execCoreShellCommand($this->phpBinaryCommand() . ' artisan --version --no-ansi', $output);
        if ($exitCode !== 0) {
            foreach (array_slice($output, -8) as $line) {
                $this->line((string) $line);
            }
        }

        return $exitCode === 0;
    }

    /**
     * Put vendor back the way the lock file described it before the update.
     *
     * Restoring custom/composer.json alone is not enough: Composer has already written
     * the new lock file and replaced part of vendor. `composer install` from the old lock
     * file downgrades what was updated and reinstalls what a failed step left half removed.
     * It restores the dev dependencies as they were too: absent from a vendor installed
     * without them, back in a development checkout even when --no-dev removed them.
     *
     * @since 3.5.9
     * @param string|null $originalLockContents Lock file contents before the update, null when there was none.
     * @return void
     */
    protected function rollbackVendor(?string $originalLockContents): void
    {
        if ($originalLockContents === null) {
            return;
        }

        file_put_contents($this->composerLock, $originalLockContents);
        $this->warn('Composer update failed; restoring the previous dependencies.');

        $arguments = ['command' => 'install'];
        if ($this->devDependenciesInstalled === null ? $this->commandOptionEnabled('no-dev') : !$this->devDependenciesInstalled) {
            $arguments['--no-dev'] = true;
        }

        $composerCommand = $this->composerProcessCommand();
        try {
            $exitCode = $composerCommand === null
                ? $this->runComposerInProcess($arguments)
                : $this->runComposerProcess($composerCommand, $arguments);
        } catch (\Throwable $exception) {
            $exitCode = self::FAILURE;
            $this->line($exception->getMessage());
        }

        if ($exitCode !== 0) {
            $this->error('Restoring the previous dependencies failed. Run "composer install" in ' . EVO_CORE_PATH . ' manually.');
        }
    }

    /**
     * Whether core/vendor holds the dev dependencies, as Composer noted it.
     *
     * Composer 2 writes "dev" to vendor/composer/installed.json on every install and
     * update: false after --no-dev, which is how the releases and the installers set
     * a site up.
     *
     * @since 3.5.9
     * @return bool|null Null when the file or the flag is missing (no vendor yet, Composer 1).
     */
    protected function readDevDependenciesInstalled(): ?bool
    {
        $installed = json_decode((string) @file_get_contents($this->installedJson), true);

        return is_array($installed) && is_bool($installed['dev'] ?? null) ? $installed['dev'] : null;
    }

    protected function commandOptionEnabled(string $name): bool
    {
        return $this->hasCommandOption($name) && (bool) $this->option($name);
    }

    protected function hasCommandOption(string $name): bool
    {
        return $this->getDefinition()->hasOption($name);
    }

    protected function restoreComposerState($composerExisted, $originalComposerContents)
    {
        if ($composerExisted) {
            file_put_contents($this->composer, (string) $originalComposerContents);
            return;
        }

        if (file_exists($this->composer)) {
            @unlink($this->composer);
        }
    }
}
