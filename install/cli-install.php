<?php

use ExecWithFallback\ExecWithFallback;
use EvolutionCMS\Facades\Console;
use EvolutionCMS\Services\MySqlBackupClient;

$base_path = dirname(__DIR__) . '/';
defined('EVO_API_MODE') || define('EVO_API_MODE', true);
defined('EVO_BASE_PATH') || define('EVO_BASE_PATH', $base_path);
defined('EVO_SITE_URL') || define('EVO_SITE_URL', '/');
defined('EVO_CORE_PATH') || define('EVO_CORE_PATH', $base_path . 'core/');
defined('IN_INSTALL_MODE') || define('IN_INSTALL_MODE', true);
defined('EVO_CLI') || define('EVO_CLI', true);

require_once EVO_BASE_PATH . 'install/src/functions.php';
/**
 * EVO Cli Installer/Updater
 * php cli-install.php --typeInstall=1 --databaseType=pgsql --databaseServer=localhost --database=db_name --databaseUser=serious --databasePassword=serious  --tablePrefix=evo_ --cmsAdmin=admin --cmsAdminEmail=serious2008@gmail.com --cmsPassword=123456 --language=uk --removeInstall=y
 * php cli-install.php --typeInstall=1 --databaseType=sqlite --database=evolution --tablePrefix=evo_ --cmsAdmin=admin --cmsAdminEmail=serious2008@gmail.com --cmsPassword=123456 --language=uk --removeInstall=y
 * php cli-install.php --typeInstall=2 --removeInstall=y
 *
 * The sqlite database is created as core/database/<--database>.sqlite; --database is a name
 * (folders split by /), not a path, so it cannot leave core/database
 * Use --skipComposer=y to keep the already installed dependencies untouched.
 * Missing or invalid values can prompt for input. EOF at a prompt exits with code 1;
 * an empty input line, rather than EOF, is required to accept a prompt's default.
 * An update restores the packages of core/custom/composer.json unless --skipComposer=y is given,
 * at the versions the last restore noted; --updateCustomPackages=y lets Composer choose others.
 * When they cannot be restored, the update ends incomplete: exit code 1, install/ kept.
 *
 * Switching versions (a release, the 3.5.x branch, a fork) with this installer: lay the files
 * of the wanted version over the site, then run the update (--typeInstall=2), for example
 *   composer create-project --no-install evolution-cms/evolution /tmp/evo 3.5.x-dev && cp -a /tmp/evo/. ..
 * From core/, "php artisan make:site update <version, branch or GitHub URL>" does all of it at once.
 * See "Update and switch versions" in README.md.
 **/

function runCliInstall(array $argv): int
{
    try {
        $install = new InstallEvo($argv);
        $install->start();
    } catch (RuntimeException $exception) {
        error($exception->getMessage());

        return 1;
    }

    return 0;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(runCliInstall($argv));
}

/**
 * Run CLI installation or update steps, prompting only for missing or invalid input.
 * Input prompts throw on EOF so unattended runs terminate instead of retrying forever.
 */
class InstallEvo
{
    /**
     * Run Composer update through the ExecWithFallback library.
     *
     * This replaces the previous manual fallback chain (passthru → exec → shell_exec)
     * with the unified ExecWithFallback::exec() which automatically tries methods in order:
     * exec() → passthru() → popen() → proc_open() → shell_exec() → Exception.
     *
     * @return bool Whether Composer ran and exited with 0.
     */
    protected function runComposerUpdate(string $cmd): bool
    {
        // This runs before the core bootstraps, and install() keeps core/vendor/autoload.php
        // out until it has run, so nothing has registered the Composer autoloader yet.
        if (!loadExecWithFallback()) {
            warning('⚠ The exec-with-fallback package is missing. Run "composer update" manually.');
            return false;
        }

        $out = [];
        $exitCode = 0;
        try {
            ExecWithFallback::exec($cmd, $out, $exitCode);
            if (!empty($out) && is_array($out)) {
                echo implode(PHP_EOL, $out), PHP_EOL;
            }
            // The archive ships a complete vendor directory, so a failed update (no
            // network, say) leaves a working install behind: say so instead of
            // reporting nothing.
            if ((int) $exitCode !== 0) {
                warning('⚠ Composer update failed with exit code ' . (int) $exitCode . '; the dependencies shipped with the archive are kept.');
                warning('⚠ Run "composer update" in the core directory once the server can reach Packagist, or install with --skipComposer=y offline.');
                return false;
            }
        } catch (\Exception $e) {
            info('- No command execution methods available (all disabled).');
            warning('⚠ Run "composer update" manually.');
            return false;
        }

        return true;
    }

    public $typeInstall = '';
    public $databaseType = '';
    public $databaseServer = '';
    public $database = '';
    public $databaseUser = '';
    public $databasePassword = '';
    public $tablePrefix = '';
    public $cmsAdmin = '';
    public $cmsAdminEmail = '';
    public $cmsPassword = '';
    public $language = '';
    public $removeInstall = '';
    public $skipComposer = '';
    public $updateCustomPackages = '';
    public $database_charset = 'utf8mb4';
    public $database_collation = 'utf8mb4_unicode_520_ci';
    public $dbh;
    public $evo;
    public $version;

    function __construct($argv)
    {
        $args = array_slice($argv, 1);
        foreach ($args as $arg) {
            $tmp = array_map('trim', explode('=', $arg));
            if (count($tmp) === 2) {
                $k = ltrim($tmp[0], '-');

                $cli_variables[$k] = $tmp[1];
                if (isset($this->{$k})) {
                    $this->{$k} = $tmp[1];
                }
            }
        }
    }

    public function start(): void
    {
        if (!in_array((int)$this->typeInstall, [1, 2], true)) {
            $answer = $this->choice(
                'Please choose your variant of install:',
                ['Install', 'Update'],
                0
            );
            $this->typeInstall = $answer === 'Install' ? 1 : 2;
        }

        match ((int)$this->typeInstall) {
            1 => $this->install(),
            2 => $this->update(),
            default => $this->start(),
        };
    }

    public function read_line($message, $message2 = "")
    {
        info($message);
        return readline($message2);
    }

    /**
     * Stylized console selection (no kernel dependency).
     *
     * @param string $question  Question text
     * @param array  $options   ['Install', 'Update', …]
     * @param int    $default   Default option index
     * @return string           Selected element of the $options array
     * @throws RuntimeException When stdin reaches EOF before a selection is supplied.
     */
    public function choice(string $question, array $options, int $default = 0): string
    {
        // ── ANSI colors, if the terminal supports them
        $useColor = function_exists('stream_isatty') && stream_isatty(STDOUT);
        $c = $useColor
            ? [
                'yellowBold' => "\e[1;33m",
                'yellow' => "\e[0;33m",
                'cyan' => "\e[0;36m",
                'green' => "\e[0;32m",
                'blue' => "\e[1;34m",
                'reset' => "\e[0m",
            ]
            : array_fill_keys(['yellowBold', 'yellow', 'cyan', 'green', 'blue', 'reset'], '');

        /* 1. Question */
        echo PHP_EOL . $c['yellowBold'] . $question . $c['reset'] . PHP_EOL;

        /* 2. List of options */
        foreach ($options as $i => $label) {
            $idx = $i + 1;
            $def = $i === $default ? $c['green'] . ' *' . $c['reset'] : '';
            printf("  [%s%2d%s] %s%s\n",
                $c['yellow'], $idx, $c['reset'], $label, $def
            );
        }

        /* 3. User input */
        $max = count($options);
        do {
            $answer = readline("Choose [1-{$max}]: ");
            if ($answer === false) {
                throw new RuntimeException('End of input while waiting for: ' . $question . ' Supply the required CLI arguments or provide stdin.');
            }
            if ($answer === '' && isset($options[$default])) {
                return $options[$default];
            }
            $idx = (int)$answer - 1;
        } while (!isset($options[$idx]));

        return $options[$idx];
    }

    /**
     * Prompts the user for a string.
     *
     * @param string      $question  Question text («Please enter database server»)
     * @param string|null $default   Default value if Enter is pressed
     * @return string
     * @throws RuntimeException When stdin reaches EOF; defaults apply only to an empty line.
     */
    public function ask(string $question, ?string $default = null): string
    {
        $useColor = function_exists('stream_isatty') && stream_isatty(STDOUT);
        $yellow = $useColor ? "\e[1;33m" : '';
        $reset = $useColor ? "\e[0m"    : '';

        $suffix = $default !== null ? " [{$default}]" : '';
        echo PHP_EOL . $yellow . $question . $suffix . $reset . PHP_EOL;

        $answer = readline('➤ ');
        if ($answer === false) {
            throw new RuntimeException('End of input while waiting for: ' . $question . ' Supply the required CLI arguments or provide stdin.');
        }
        return $answer !== '' ? trim($answer) : (string) $default;
    }

    public function initEvo()
    {
        include '../index.php';
        $this->evo = evo();
        $this->version = evo()->getVersionData()['full_appname'] ?? 'almost current version';
    }

    public function update()
    {
        $this->initEvo();
        $backupWarning = MySqlBackupClient::configuredCapabilityWarning();
        if ($backupWarning !== null) {
            warning(MySqlBackupClient::message($backupWarning));
        }
        $installMigrationsPath = EVO_BASE_PATH . 'install/stubs/migrations';
        bootstrapInstallMigrationHistory($installMigrationsPath);
        Console::call('migrate', ['--path' => $installMigrationsPath, '--realpath' => true, '--force' => true]);
        seed('update');
        // The manager menu reads settings_version; keep it on the installed version.
        \EvolutionCMS\Models\SystemSetting::query()->updateOrCreate(
            ['setting_name' => 'settings_version'],
            ['setting_value' => (string) evo()->getVersionData('version')]
        );
        // Apply core-only migrations (core/database/migrations) not present in the
        // install/stubs chain, e.g. the system task tables. Runs after seeding so the
        // guarded ACL repairs inside those migrations detect a healthy baseline.
        Console::call('migrate', ['--force' => true]);
        foreach ([evo()->getSiteCacheFilePath(), evo()->getSitePublishingFilePath()] as $cacheFile) {
            if (is_file($cacheFile)) {
                unlink($cacheFile);
            }
        }
        // Last, once the database is updated: Composer rewrites core/vendor, which this
        // process still loads classes from, and a failure here leaves only this step to redo.
        if (!$this->restoreCustomPackages()) {
            if (ob_get_level() > 0) {
                ob_end_flush();
            }

            throw new RuntimeException('Update incomplete: the custom Composer packages were not restored or migrated, so the site does not load them.'
                . ' The install folder was kept. Run the command above, then remove the install folder.');
        }
        echo 'Evolution CMS updated!' . "\n";
        $this->printSiteUrlHint();
        $this->checkRemoveInstall();
        $this->removeInstall();
    }

    /**
     * Bring back the packages core/custom/composer.json adds through the merge plugin.
     *
     * The files laid over the site (an archive, composer create-project) brought their
     * own composer.lock and vendor, which know nothing of these packages, so they were
     * no longer autoloaded. The web installer restores them the same way, through
     * restoreCustomComposerPackages(), which keeps the Composer of core/vendor from
     * replacing the packages it runs on.
     *
     * @since 3.5.9
     * @return bool False when they could not be restored or their migrations failed; true when they were, there were none, or --skipComposer=y.
     */
    public function restoreCustomPackages(): bool
    {
        $names = array_keys((new \EvolutionCMS\Services\CustomComposerPackages(EVO_CORE_PATH))->constraints());
        if ($names === []) {
            return true;
        }

        if ($this->skipComposer === 'y') {
            warning('⚠ Custom Composer packages were not restored (--skipComposer=y). Run "composer update ' . implode(' ', $names) . ' --with-dependencies" in the core directory.');
            return true;
        }

        info('- Restoring custom Composer packages: ' . implode(' ', $names));
        $updated = false;
        $result = restoreCustomComposerPackages(
            fn (string $command): array => $this->runComposerCommand($command),
            function () use (&$updated): void {
                $updated = true;
                $this->discoverPackages();
            },
            $this->composerForRestore(),
            $this->updateCustomPackages === 'y'
        );

        if ($result['output'] !== '') {
            echo $result['output'], PHP_EOL;
        }
        if ($result['restored']) {
            success('✔ Custom Composer packages restored');

            return !$updated || $this->migrateCustomPackages();
        }

        warning('⚠ Custom Composer packages were not restored. Run in the site root: ' . $result['command']);
        if ($result['consent']) {
            warning('⚠ Or run the update again with --updateCustomPackages=y to accept these changes.');
        }

        return false;
    }

    /**
     * Apply the migrations of the restored packages.
     *
     * The core migrations ran before Composer, when the packages were not installed yet, and
     * --updateCustomPackages=y may bring versions with new migrations. A new process: this one
     * has not registered the providers that load them.
     *
     * @since 3.5.9
     */
    protected function migrateCustomPackages(): bool
    {
        info('- Running migrations of the custom Composer packages');
        [$exitCode, $output] = $this->runArtisanCommand('migrate --force');
        if ($exitCode === 0) {
            return true;
        }

        echo installerOutputTail($output), PHP_EOL;
        warning('⚠ Migrations of the custom Composer packages failed. Run in the core directory: php artisan migrate --force');

        return false;
    }

    /**
     * Run an Artisan command in a new PHP process.
     *
     * @return array{0: int, 1: string} Exit code and output.
     */
    protected function runArtisanCommand(string $arguments): array
    {
        return installerRunCommand(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(EVO_CORE_PATH . 'artisan') . ' ' . $arguments . ' 2>&1');
    }

    /**
     * Run a Composer command for restoreCustomPackages().
     *
     * @return array{0: int, 1: string} Exit code and output.
     */
    protected function runComposerCommand(string $command): array
    {
        return installerRunCommand($command);
    }

    /**
     * The Composer restoreCustomPackages() uses; null lets it find one.
     *
     * @return array{command: string, standalone: bool}|null
     */
    protected function composerForRestore(): ?array
    {
        return null;
    }

    /**
     * Register the providers of the restored packages; the update ran with --no-scripts.
     */
    protected function discoverPackages(): void
    {
        Console::call('package:discover');
    }

    /**
     * Tell where console commands take the site URL from; printed while the install folder,
     * which holds the text, still exists.
     *
     * @since 3.5.13
     */
    public function printSiteUrlHint(): void
    {
        $_lang = [];
        require EVO_BASE_PATH . 'install/src/lang/en.inc.php';
        echo '- ' . strip_tags($_lang['console_site_url_note']) . PHP_EOL;
    }

    public function install()
    {
        $this->checkDatabaseType();
        $this->checkDatabaseServer();
        $this->checkDatabaseUser();
        $this->checkDatabasePassword();
        $this->checkConnectToDatabase();
        $this->checkDatabase();
        $this->checkConnectToDatabaseWithBase();
        $this->checkTablePrefix();
        $this->checkIssetTablePrefix();
        $this->checkCmsAdmin();
        $this->checkCmsAdminEmail();
        $this->checkCmsPassword();
        $this->checkLanguage();
        $this->composerUpdate();
        // Only now: the check loads core/vendor/autoload.php, and a process that has
        // registered the classmap before composerUpdate() keeps it while the update
        // replaces packages, then fails on a class only the new versions have.
        $backupWarning = installBackupCapabilityWarning($this->dbh, $this->databaseServer, $this->database,
            $this->databaseUser, $this->databasePassword, $this->tablePrefix);
        if ($backupWarning !== null) {
            warning(MySqlBackupClient::message($backupWarning));
        }
        $this->realInstall();
        $this->printSiteUrlHint();
        $this->checkRemoveInstall();
        $this->removeInstall();
        echo "\033[1;33;44mNow you use {$this->version}\033[0m" . PHP_EOL;
    }

    public function checkDatabaseType()
    {
        $dbTypes = ['pgsql', 'mysql', 'sqlite'];
        while (!in_array($this->databaseType, $dbTypes)) {
            $this->databaseType = $this->choice(
                'Please choose your database type:',
                $dbTypes
            );
        }
    }

    /**
     * A file based sqlite database has no server, user or password.
     */
    public function isSqlite(): bool
    {
        return $this->databaseType === 'sqlite';
    }

    public function checkDatabaseServer()
    {
        if ($this->isSqlite()) {
            return;
        }

        while ($this->databaseServer === '') {
            $this->databaseServer = $this->ask('Please enter database server:', 'localhost');
        }
    }

    /**
     * The same rule as the web installer: for sqlite, a name below core/database, never a path that
     * reaches the database of another site on the host.
     */
    public function checkDatabase()
    {
        while (true) {
            try {
                $this->database = validateDbName($this->database, $this->databaseType);

                return;
            } catch (InvalidArgumentException $e) {
                if ($this->database !== '') {
                    error('✖ ' . $e->getMessage());
                }
            }
            $this->database = $this->ask('Please enter database:', '');
        }
    }

    public function checkDatabaseUser()
    {
        if ($this->isSqlite()) {
            return;
        }

        while ($this->databaseUser === '') {
            $this->databaseUser = $this->ask('Please enter database user:', '');
        }
    }

    public function checkDatabasePassword()
    {
        if ($this->isSqlite()) {
            return;
        }

        while ($this->databasePassword === '') {
            $this->databasePassword = $this->ask('Please enter database password:', '');
        }
    }

    public function checkTablePrefix()
    {
        while ($this->tablePrefix === '') {
            $this->tablePrefix = $this->ask('Please enter table_prefix:', 'evo_');
        }
    }

    public function checkCmsAdmin()
    {
        while ($this->cmsAdmin === '') {
            $this->cmsAdmin = $this->ask('Please enter you login for access to manager:', '');
        }
    }

    public function checkCmsAdminEmail()
    {
        while ($this->cmsAdminEmail === '') {
            $this->cmsAdminEmail = $this->ask('Please enter you email:', '');
        }
    }

    public function checkCmsPassword()
    {
        while ($this->cmsPassword === '') {
            $this->cmsPassword = $this->ask('Please enter you password for access to manager:', '');
        }
    }

    public function checkLanguage()
    {
        $langs = [];
        if ($handle = opendir(EVO_CORE_PATH . 'lang')) {
            while (false !== ($file = readdir($handle))) {
                if (is_dir(EVO_CORE_PATH . 'lang/' . $file) && $file != '.' && $file != '..') {
                    $langs[] = $file;
                }
            }
            closedir($handle);
        }

        if (!in_array($this->language, $langs)) {
            sort($langs);
            unset($langs[array_search('en', $langs)]);
            $this->language = $this->choice(
                'Please choose your language:',
                array_merge(['en'], $langs),
                0
            );
        }
        if (!in_array($this->language, $langs)) {
            $this->checkLanguage();
        }
    }

    public function checkRemoveInstall()
    {
        // initEvo() includes ../index.php, which opens an output buffer. Discarding it
        // threw away everything the update printed, warnings with a command to run included.
        if (ob_get_level() > 0) {
            ob_end_flush();
        }

        if (!in_array($this->removeInstall, ['y', 'n'], true)) {
            $this->removeInstall = $this->choice(
                'Do you want remove install directory:',
                ['y', 'n'],
                0
            );
        }

        if (!in_array($this->removeInstall, ['y', 'n'], true)) {
            $this->checkRemoveInstall();
        }
    }

    public function checkConnectToDatabase()
    {
        if ($this->isSqlite()) {
            $this->checkDatabase();
            $databaseFile = sqliteDbNameToPath($this->database);
            $databaseDir = dirname($databaseFile);

            if (!is_dir($databaseDir)) {
                mkdir($databaseDir, 0755, true);
            }

            try {
                $this->dbh = new PDO('sqlite:' . $databaseFile);
            } catch (PDOException $e) {
                error('✖ ' . $e->getMessage());
                $this->databaseType = '';
                $this->database = '';
                $this->install();
            }

            return;
        }

        try {
            $this->dbh = new PDO($this->databaseType . ':host=' . $this->databaseServer, $this->databaseUser, $this->databasePassword);
        } catch (PDOException $e) {
            error('✖ ' . $e->getMessage());
            $this->dbh = false;
        }
        if ($this->dbh === false) {
            $this->databaseType = '';
            $this->databaseServer = '';
            $this->databaseUser = '';
            $this->databasePassword = '';
            $this->database = '';
            $this->install();
        }
    }

    public function checkConnectToDatabaseWithBase()
    {
        if ($this->isSqlite()) {
            // The database file is the connection itself, it was opened already.
            return;
        }

        $error = 0;
        try {
            $dbh_alt = new PDO($this->databaseType . ':host=' . $this->databaseServer . ';dbname=' . $this->database, $this->databaseUser, $this->databasePassword);
        } catch (PDOException $e) {
            $error = $e->getCode();
            if ($error != 7 && $error != 1049) {
                error('✖ ' . $e->getMessage());
                $dbh_alt = false;
            }
        }
        if ($error == 7 && $this->databaseType == 'pgsql') {
            $this->database_charset = 'utf8';
            $this->database_collation = 'utf8';
            try {
                $this->dbh->query('CREATE DATABASE "' . $this->database . '" ENCODING \'' . $this->database_charset . '\';');
                if ($this->dbh->errorCode() > 0) {
                    echo '<span id="database_fail">' . print_r($this->dbh->errorInfo(), true) . '</span>';
                }
                $error = -1;
            } catch (Exception $exception) {
                echo $exception->getMessage();
            }
        }
        if ($error == 1049 && $this->databaseType == 'mysql') {

            try {
                $query = 'CREATE DATABASE `' . $this->database . '` CHARACTER SET ' . $this->database_charset . ' COLLATE ' . $this->database_collation . ";";
                if ($this->dbh->query($query)) {
                    $error = -1;
                }

            } catch (Exception $exception) {
                echo $exception->getMessage();
            }
        }
        if ($error == -1) {
            try {
                $dbh_alt = new PDO($this->databaseType . ':host=' . $this->databaseServer . ';dbname=' . $this->database, $this->databaseUser, $this->databasePassword);
            } catch (PDOException $e) {
                echo $e->getMessage() . "\n";
                $error = $e->getCode();
                $dbh_alt = false;
            }
        }
        if ($this->dbh === false) {
            $this->database = '';
            $this->checkDatabase();
            $this->checkConnectToDatabaseWithBase();
        } else {
            $this->dbh = $dbh_alt;
        }
    }

    public function checkIssetTablePrefix()
    {
        try {
            $result = $this->dbh->query("SELECT COUNT(*) FROM {$this->tablePrefix}site_content");
            if ($result !== false) {
                error('✖ Table prefix already exists');
                $this->tablePrefix = '';
                $this->checkTablePrefix();
                $this->checkIssetTablePrefix();
            }
        } catch (\PDOException $exception) {
        }
    }

    public function composerUpdate()
    {
        if ($this->skipComposer === 'y') {
            info('- Composer update skipped.');
            return;
        }

        $composerBin = EVO_CORE_PATH . 'vendor/bin/composer';
        $workingDir  = EVO_CORE_PATH;

        if (!is_file($composerBin)) {
            warning("⚠ Local Composer not found: {$composerBin} Please perform 'composer install' or 'composer update' manually.");
            return;
        }

        success("✔ Running composer update");

        $cmd = sprintf(
            'php %s update --no-interaction --prefer-dist --working-dir=%s',
            escapeshellarg($composerBin),
            escapeshellarg($workingDir)
        );

        if (!$this->runComposerUpdate($cmd)) {
            return;
        }

        // A site needs neither the test suite's packages nor their autoloaded
        // files, which would be included on every request. A separate pass: the
        // update above runs Composer out of the vendor directory it rewrites,
        // and resolving without them changes the order it replaces Composer's
        // own dependencies in; removing packages afterwards touches none of them.
        info('- Removing development packages');
        $this->runComposerUpdate(sprintf(
            'php %s install --no-interaction --no-dev --working-dir=%s',
            escapeshellarg($composerBin),
            escapeshellarg($workingDir)
        ));
    }

    public function realInstall()
    {
        $this->writeConfig();
        $this->initEvo();
        $this->migrationAndSeed();
        $this->installModulesAndPlugins();
        $this->clearCacheAfterInstall();
    }

    public function writeConfig()
    {
        $confph = [];
        $confph['database_server'] = $this->databaseServer;
        $confph['database_type'] = $this->databaseType;
        $confph['user_name'] = $this->databaseUser;
        $confph['password'] = $this->databasePassword;
        $confph['connection_charset'] = $this->database_charset;
        $confph['connection_collation'] = $this->database_collation;
        $confph['connection_method'] = 'SET CHARACTER SET';
        $confph['database_name'] = $this->databaseType === 'sqlite'
            ? sqliteDbNameToPath($this->database)
            : $this->database;
        $confph['table_prefix'] = $this->tablePrefix;
        $confph['lastInstallTime'] = time();
        $confph['database_engine'] = '';
        switch ($this->databaseType) {
            case 'sqlite':
                $confph['database_port'] = '';
                $confph['connection_charset'] = '';
                $confph['connection_collation'] = '';
                break;
            case 'pgsql':
                $confph['database_port'] = '5432';
                $confph['connection_charset'] = 'utf8';
                break;
            case 'mysql':
                $confph['database_port'] = '3306';
                $serverVersion = $this->dbh->getAttribute(PDO::ATTR_SERVER_VERSION);
                if (version_compare($serverVersion, '5.7.6', '<')) {
                    $confph['database_engine'] = ", 'myisam'";
                } else {
                    $confph['database_engine'] = ", 'innodb'";
                }
                break;
        }
        $configString = file_get_contents(__DIR__ . '/stubs/files/config/database/connections/default.tpl');
        $configString = parse($configString, $confph);

        $filename = $this->configFilePath();
        if (!writeInstallConfigFile($filename, $configString)) {
            throw new RuntimeException(
                "Unable to write the database configuration file: {$filename}. "
                . 'Check the file and directory permissions, then run the installer again.'
            );
        }
    }

    protected function configFilePath(): string
    {
        return EVO_CORE_PATH . 'config/database/connections/default.php';
    }

    public function migrationAndSeed()
    {
        $delete_file = 'stubs/file_for_delete.txt';
        if (file_exists($delete_file)) {
            $files = explode("\n", file_get_contents($delete_file));
            foreach ($files as $file) {
                $file = str_replace('{core}', EVO_CORE_PATH, $file);
                if (file_exists($file)) {
                    if (is_dir($file)) {
                        removeFolder($file);
                    } else {
                        unlink($file);
                    }
                }
            }
        }
        $_POST['database_type'] = $this->databaseType; // костиль для адекватної міграції
        Console::call('migrate', ['--path' => '../install/stubs/migrations', '--force' => true]);
        seed('install');
        $field = [];
        $field['password'] = $this->evo->getPasswordHash()->HashPassword($this->cmsPassword);
        $field['username'] = $this->cmsAdmin;
        $managerUser = EvolutionCMS\Models\User::create($field);
        $internalKey = $managerUser->getKey();
        $role = \EvolutionCMS\Models\UserRole::where('name', 'Administrator')->first()->getKey();
        $field = ['internalKey' => $internalKey, 'email' => $this->cmsAdminEmail, 'role' => $role, 'verified' => 1];
        $managerUser->attributes()->create($field);
        $managerUser->attributes->role = $role;
        $managerUser->attributes->save();
        $systemSettings[] = ['setting_name' => 'manager_language', 'setting_value' => $this->language];
        $systemSettings[] = ['setting_name' => 'auto_template_logic', 'setting_value' => 1];
        $systemSettings[] = ['setting_name' => 'emailsender', 'setting_value' => $this->cmsAdminEmail];
        $systemSettings[] = ['setting_name' => 'fe_editor_lang', 'setting_value' => $this->language];
        // The web installer writes these two at installLevel 4
        // (install/src/controllers/install.php); this path never reached them,
        // so a CLI-installed site had no manager_theme and the manager built
        // its stylesheet URL as media/style//style.css - a 404, leaving the
        // whole manager unstyled.
        $systemSettings[] = ['setting_name' => 'manager_theme', 'setting_value' => 'default'];
        $systemSettings[] = ['setting_name' => 'site_id', 'setting_value' => uniqid('')];
        \EvolutionCMS\Models\SystemSetting::insert($systemSettings);
        // Package providers wait for the CMS tables; registered now, their migrations run below.
        $this->evo->registerConfiguredProviders();
        // Apply core-only migrations (core/database/migrations) not present in the
        // install/stubs chain, e.g. the system task tables. Runs after seeding so the
        // guarded ACL repairs inside those migrations detect a healthy baseline.
        Console::call('migrate', ['--force' => true]);
        success('✔ All migrations is done!');
    }

    public function installModulesAndPlugins()
    {
        $pluginPath = 'assets/plugins';
        $modulePath = 'assets/modules';
        $modulePlugins = [];
        // setup plugins template files - array : name, description, type - 0:file or 1:content, file or content,properties
        $mp = &$modulePlugins;
        if (is_dir($pluginPath) && is_readable($pluginPath)) {
            $d = dir($pluginPath);
            while (false !== ($tplfile = $d->read())) {
                if (substr($tplfile, -4) != '.tpl') {
                    continue;
                }
                $params = parse_docblock($pluginPath, $tplfile);
                if (is_array($params) && count($params) > 0) {
                    $description = empty($params['version']) ? $params['description'] : "<strong>{$params['version']}</strong> {$params['description']}";
                    $mp[] = [
                        $params['name'],
                        $description,
                        "$pluginPath/{$params['filename']}",
                        $params['properties'],
                        $params['events'],
                        $params['guid'] ?? "",
                        $params['modx_category'],
                        $params['legacy_names'] ?? "",
                        array_key_exists('installset', $params) ? preg_split("/\s*,\s*/", $params['installset']) : false,
                        $params['disabled'] ?? 0
                    ];
                }
            }
            $d->close();
        }

        if (count($modulePlugins) > 0) {
            foreach ($modulePlugins as $k => $modulePlugin) {
                $name = $modulePlugin[0];
                $desc = $modulePlugin[1];
                $filecontent = $modulePlugin[2];
                $properties = $modulePlugin[3];
                $events = explode(",", $modulePlugin[4]);
                $guid = $modulePlugin[5];
                $category = $modulePlugin[6];
                $leg_names = [];
                $disabled = $modulePlugin[9];
                if (array_key_exists(7, $modulePlugin)) {
                    // parse comma-separated legacy names and prepare them for sql IN clause
                    $leg_names = preg_split('/\s*,\s*/', $modulePlugin[7]);
                }
                if (!file_exists($filecontent)) {
                    echo $name . " " . $filecontent . " not found ";
                } else {
                    // disable legacy versions based on legacy_names provided
                    if (count($leg_names)) {
                        \EvolutionCMS\Models\SitePlugin::query()->whereIn('name', $leg_names)->update(['disabled' => 1]);
                    }
                    // Create the category if it does not already exist
                    $category = getCreateDbCategory($category);
                    $array1 = preg_split("/(\/\/)?\s*\<\?php/", file_get_contents($filecontent), 2);
                    $plugin = end($array1);
                    // remove installer docblock
                    $plugin = preg_replace("/^.*?\/\*\*.*?\*\/\s+/s", '', $plugin, 1);
                    $pluginDbRecord = \EvolutionCMS\Models\SitePlugin::where('name', $name)->orderBy('id');
                    $prev_id = null;
                    if ($pluginDbRecord->count() > 0) {
                        $insert = true;
                        foreach ($pluginDbRecord->get()->toArray() as $row) {
                            $props = propUpdate($properties, $row['properties']);
                            if ($row['description'] == $desc) {
                                \EvolutionCMS\Models\SitePlugin::query()->where('id', $row['id'])->update(['plugincode' => $plugin, 'description' => $desc, 'properties' => $props]);

                                $insert = false;
                            } else {
                                \EvolutionCMS\Models\SitePlugin::query()->where('id', $row['id'])->update(['disabled' => 1]);
                            }
                            $prev_id = $row['id'];
                        }
                        if ($insert === true) {
                            $props = propUpdate($properties, $row['properties']);
                            \EvolutionCMS\Models\SitePlugin::query()->create(['name' => $name, 'plugincode' => $plugin, 'description' => $desc, 'properties' => $props, 'moduleguid' => $guid, 'disabled' => 0, 'category' => $category]);
                        }
                    } else {
                        $properties = parseProperties($properties, true);
                        \EvolutionCMS\Models\SitePlugin::query()->create(['name' => $name, 'plugincode' => $plugin, 'description' => $desc, 'properties' => $properties, 'moduleguid' => $guid, 'disabled' => $disabled, 'category' => $category]);
                    }
                    // add system events
                    if (count($events) > 0) {
                        $sitePlugin = \EvolutionCMS\Models\SitePlugin::where('name', $name)->where('description', $desc)->first();
                        if (!is_null($sitePlugin)) {
                            $id = $sitePlugin->id;

                            // add new events
                            foreach ($events as $event) {
                                $eventName = \EvolutionCMS\Models\SystemEventname::where('name', $event)->first();
                                if (!is_null($eventName)) {
                                    $prev_priority = null;
                                    if ($prev_id) {
                                        $pluginEvent = \EvolutionCMS\Models\SitePluginEvent::query()
                                            ->where('pluginid', $prev_id)
                                            ->where('evtid', $eventName->getKey())->first();
                                        if (!is_null($pluginEvent)) {
                                            $prev_priority = $pluginEvent->priority;
                                        }
                                    }
                                    if (is_null($prev_priority)) {
                                        $pluginEvent = \EvolutionCMS\Models\SitePluginEvent::query()
                                            ->where('evtid', $eventName->getKey())
                                            ->orderBy('priority', 'DESC')->first();
                                        if (!is_null($pluginEvent)) {
                                            $prev_priority = $pluginEvent->priority;
                                            $prev_priority++;
                                        }
                                    }
                                    if (is_null($prev_priority)) {
                                        $prev_priority = 0;
                                    }
                                    $arrInsert = ['pluginid' => $id, 'evtid' => $eventName->getKey(), 'priority' => $prev_priority];
                                    \EvolutionCMS\Models\SitePluginEvent::query()
                                        ->firstOrCreate($arrInsert);
                                }
                            }

                            // remove absent events
                            \EvolutionCMS\Models\SitePluginEvent::query()->join('system_eventnames', function ($join) use ($events) {
                                $join->on('site_plugin_events.evtid', '=', 'system_eventnames.id')
                                    ->whereIn('name', $events);
                            })
                                ->whereNull('name')
                                ->where('pluginid', $id)->delete();
                        }
                    }
                }
            }
        }
        $moduleModules = [];
        $moduleDependencies = [];
        $mm = &$moduleModules;
        $mdp = &$moduleDependencies;
        if (is_dir($modulePath) && is_readable($modulePath)) {
            $d = dir($modulePath);
            while (false !== ($tplfile = $d->read())) {
                if (!str_ends_with($tplfile, '.tpl')) {
                    continue;
                }
                $params = parse_docblock($modulePath, $tplfile);
                if (is_array($params) && count($params) > 0) {
                    $description = empty($params['version']) ? $params['description'] : "<strong>{$params['version']}</strong> {$params['description']}";
                    $mm[] = [
                        $params['name'],
                        $description,
                        "$modulePath/{$params['filename']}",
                        $params['properties'] ?? "",
                        $params['guid'] ?? "",
                        $params['shareparams'] ?? 0,
                        $params['modx_category'] ?? "",
                        array_key_exists('installset', $params) ? preg_split("/\s*,\s*/", $params['installset']) : false
                    ];
                }
                if ((int)$params['shareparams'] || !empty($params['dependencies'])) {
                    $dependencies = explode(',', $params['dependencies']);
                    foreach ($dependencies as $dependency) {
                        $dependency = explode(':', $dependency);
                        switch (trim($dependency[0])) {
                            case 'template':
                                $mdp[] = [
                                    'module' => $params['name'],
                                    'table' => 'templates',
                                    'column' => 'templatename',
                                    'type' => 50,
                                    'name' => trim($dependency[1])
                                ];
                                break;
                            case 'tv':
                            case 'tmplvar':
                                $mdp[] = [
                                    'module' => $params['name'],
                                    'table' => 'tmplvars',
                                    'column' => 'name',
                                    'type' => 60,
                                    'name' => trim($dependency[1])
                                ];
                                break;
                            case 'chunk':
                            case 'htmlsnippet':
                                $mdp[] = [
                                    'module' => $params['name'],
                                    'table' => 'htmlsnippets',
                                    'column' => 'name',
                                    'type' => 10,
                                    'name' => trim($dependency[1])
                                ];
                                break;
                            case 'snippet':
                                $mdp[] = [
                                    'module' => $params['name'],
                                    'table' => 'snippets',
                                    'column' => 'name',
                                    'type' => 40,
                                    'name' => trim($dependency[1])
                                ];
                                break;
                            case 'plugin':
                                $mdp[] = [
                                    'module' => $params['name'],
                                    'table' => 'plugins',
                                    'column' => 'name',
                                    'type' => 30,
                                    'name' => trim($dependency[1])
                                ];
                                break;
                            case 'resource':
                                $mdp[] = [
                                    'module' => $params['name'],
                                    'table' => 'content',
                                    'column' => 'pagetitle',
                                    'type' => 20,
                                    'name' => trim($dependency[1])
                                ];
                                break;
                        }
                    }
                }
            }
            $d->close();
            success('✔ All plugins is installed!');
        }
        // Install Modules
        if (count($moduleModules) > 0) {
            foreach ($moduleModules as $k => $moduleModule) {
                $name = $moduleModule[0];
                $desc = $moduleModule[1];
                $filecontent = $moduleModule[2];
                $properties = $moduleModule[3];
                $guid = $moduleModule[4];
                $shared = $moduleModule[5];
                $category = $moduleModule[6];
                if (!file_exists($filecontent)) {
                    echo $name . " " . $filecontent . " not found ";
                } else {
                    // Create the category if it does not already exist
                    $category = getCreateDbCategory($category);

                    $array = preg_split("/(\/\/)?\s*\<\?php/", file_get_contents($filecontent), 2);
                    $module = end($array);
                    // remove installer docblock
                    $module = preg_replace("/^.*?\/\*\*.*?\*\/\s+/s", '', $module, 1);
                    $moduleDb = \EvolutionCMS\Models\SiteModule::query()->where('name', $name)->first();
                    if (!is_null($moduleDb)) {
                        $props = propUpdate($properties, $moduleDb->properties);
                        \EvolutionCMS\Models\SiteModule::query()->where('name', $name)->update(['modulecode' => $module, 'description' => $desc, 'properties' => $props, 'enable_sharedparams' => $shared]);
                    } else {
                        $props = parseProperties($properties, true);
                        $newModule = \EvolutionCMS\Models\SiteModule::query()->create(['name' => $name, 'guid' => $guid, 'category' => $category, 'modulecode' => $module, 'description' => $desc, 'properties' => $props, 'enable_sharedparams' => $shared]);
                        // bundled modules ship with a default role restriction
                        \EvolutionCMS\Models\SiteModuleRole::applyDefaultsFor((int)$newModule->getKey(), $name);
                    }
                }
            }
            success('✔ All modules is installed!');
        }
    }

    public function clearCacheAfterInstall()
    {
        if (file_exists(EVO_BASE_PATH . 'assets/cache/installProc.inc.php')) {
            @chmod(EVO_BASE_PATH . 'assets/cache/installProc.inc.php', 0755);
            unlink(EVO_BASE_PATH . 'assets/cache/installProc.inc.php');
        }
        file_put_contents(EVO_CORE_PATH . '.install', time());
        $this->evo->clearCache('full');
        success('✔ Cache after Install cleared!');
    }

    public function removeInstall()
    {
        if ($this->removeInstall == 'y') {
            $path = __DIR__ . '/';
            removeFolder($path);
            if (file_exists(EVO_BASE_PATH . '.tx')) {
                removeFolder(EVO_BASE_PATH . '.tx');
            }
            if (file_exists(EVO_BASE_PATH . 'vendor')) {
                removeFolder(EVO_BASE_PATH . 'vendor');
            }
            if (file_exists(EVO_BASE_PATH . 'README.md')) {
                unlink(EVO_BASE_PATH . 'README.md');
            }
            if (file_exists(EVO_BASE_PATH . 'composer.json')) {
                unlink(EVO_BASE_PATH . 'composer.json');
            }
            if (file_exists(EVO_BASE_PATH . 'composer.lock')) {
                unlink(EVO_BASE_PATH . 'composer.lock');
            }
            if (file_exists(EVO_BASE_PATH . 'ng.inx')) {
                unlink(EVO_BASE_PATH . 'ng.inx');
            }
            if (file_exists(EVO_BASE_PATH . 'config.php.example')) {
                unlink(EVO_BASE_PATH . 'config.php.example');
            }
            if (file_exists(EVO_BASE_PATH . 'robots.txt') && file_exists(EVO_BASE_PATH . 'sample-robots.txt')) {
                unlink(EVO_BASE_PATH . 'sample-robots.txt');
            }
            success('✔ Install folder deleted!');
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit();
}
