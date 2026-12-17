<?php

const ANSI_BOLD_GREEN = "\033[1;32m";
const ANSI_BOLD_RED = "\033[1;31m";
const ANSI_BOLD_YELLOW = "\033[1;33m";
const ANSI_RESET = "\033[0m";
const ADMIN_PASSWORD_MIN_LENGTH = 8;
/**
 * @param  string  $install_language
 * @return string
 */
function getLangOptions($install_language = 'en')
{
    $langs = [];
    if ($handle = opendir(__DIR__ . '/lang/')) {
        while (false !== ($file = readdir($handle))) {
            if (strpos($file, '.')) {
                $langs[] = str_replace('.inc.php', '', $file);
            }
        }
        closedir($handle);
    }
    sort($langs);
    $_ = [];
    foreach ($langs as $language) {
        $abrv_language = explode('-', $language);
        $selected = ($language === $install_language) ? 'selected' : '';
        $_[] = '<option value="' . $language . '" ' . $selected . '>' . ucwords($abrv_language[0]) . '</option>' . "\n";
    }

    return implode("\n", $_);
}

/**
 * Determine whether the installer can create or replace its database config file.
 */
function hasInstallConfigPermissions(string $filename): bool
{
    if (file_exists($filename)) {
        return is_file($filename) && is_readable($filename) && is_writable($filename);
    }

    $directory = dirname($filename);
    $directoryIsTraversable = DIRECTORY_SEPARATOR === '\\' || is_executable($directory);

    return is_dir($directory)
        && is_readable($directory)
        && is_writable($directory)
        && $directoryIsTraversable;
}

/**
 * Write the generated database config without passing an invalid handle to stream functions.
 */
function writeInstallConfigFile(string $filename, string $configString): bool
{
    if (file_exists($filename)) {
        @chmod($filename, 0600);
    }

    $handle = @fopen($filename, 'wb');
    if (!is_resource($handle)) {
        return false;
    }

    $length = strlen($configString);
    $written = 0;
    $complete = true;

    try {
        while ($written < $length) {
            $bytes = @fwrite($handle, substr($configString, $written));
            if ($bytes === false || $bytes === 0) {
                $complete = false;
                break;
            }

            $written += $bytes;
        }

        if ($complete && !@fflush($handle)) {
            $complete = false;
        }
    } finally {
        @fclose($handle);
    }

    if (!$complete || $written !== $length) {
        return false;
    }

    // Use conventional shared-hosting permissions: owner read/write, everyone else read-only.
    @chmod($filename, 0644);
    clearstatcache(true, $filename);

    return is_readable($filename) && is_writable($filename);
}

function escapeHtmlAttribute($unescaped) {
    return htmlspecialchars($unescaped, ENT_QUOTES, 'UTF-8');
}

function adminPasswordMinLengthMessage(): string
{
    return sprintf('Admin password should have at least %d characters', ADMIN_PASSWORD_MIN_LENGTH);
}

function getDatabaseCharset($database_collation, $driver): string
{
    if ($driver === 'pgsql') {
            // "en_US.UTF-8", "C.UTF-8", "en_US.utf8", "en-US-x-icu", "fr_FR.iso88591", "ja_JP.eucjp"
        if (strpos($database_collation, '.') !== false) {
            $database_charset = substr($database_collation, strpos($database_collation, '.') + 1);
        } else {
                // Default for C, POSIX, ICU or unknown collations
            $database_charset = 'UTF8';
        }
        $database_charset = str_ireplace(['utf-8', 'utf8'], 'UTF8', $database_charset);
    } elseif ($driver === 'sqlite') {
        $database_charset = 'utf8';
    } else {
            // MySQL 5.7 & 8.0: "utf8mb4_general_ci", "utf8_unicode_ci", "latin1_swedish_ci"
            // MySQL 8.0+: "utf8mb4_0900_ai_ci" (with version number)
        $first_underscore_pos = strpos($database_collation, '_');
        if ($first_underscore_pos !== false) {
            $database_charset = substr($database_collation, 0, $first_underscore_pos);
        } else {
                // Fallback if no underscore found (shouldn't happen with valid collations)
            $database_charset = 'utf8mb4';
        }
    }
    return $database_charset;
}

function databaseHostParts(string $host): array
{
    $host = trim($host);
    $port = null;

    if (preg_match('/^\[([0-9a-f:.]+)\](?::([0-9]{1,5}))?$/i', $host, $matches)) {
        $host = $matches[1];
        $port = $matches[2] ?? null;
    } elseif (substr_count($host, ':') === 1) {
        [$host, $port] = explode(':', $host, 2);
    }

    if ($port !== null && ($port === '' || filter_var($port, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]) === false)) {
        throw new InvalidArgumentException('Database port should be a number from 1 to 65535');
    }

    return ['host' => $host, 'port' => $port];
}

/**
 * The database settings fixed outside the installer: the connection config asks the environment
 * first, so these win over whatever the form says.
 *
 * @param list<string>|null $envFiles
 * @return list<string>
 */
function databaseEnvOverrides(?array $envFiles = null): array
{
    $content = '';
    foreach ($envFiles ?? [EVO_CORE_PATH . 'custom/.env', dirname(EVO_CORE_PATH) . '/.env'] as $file) {
        $content .= is_file($file) ? file_get_contents($file) . "\n" : '';
    }

    return array_values(array_filter(
        ['DB_TYPE', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'DB_CHARSET', 'DB_COLLATION', 'DB_PREFIX'],
        static fn (string $name): bool => getenv($name) !== false
            || preg_match('/^\s*(?:export\s+)?' . $name . '\s*=/m', $content) === 1
    ));
}

function databaseDsn(string $driver, string $host, ?string $database = null): string
{
    $parts = databaseHostParts($host);
    $dsn = $driver . ':host=' . $parts['host'];

    if ($parts['port'] !== null) {
        $dsn .= ';port=' . $parts['port'];
    }

    if ($database !== null && $database !== '') {
        $dsn .= ';dbname=' . $database;
    }

    return $dsn;
}

/** @return array{notice: string, detail: string}|null See MySqlBackupClient::capabilityWarning(). */
function installBackupCapabilityWarning(PDO $pdo, string $host, string $database, string $username, string $password, string $prefix): ?array
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql' || !is_file(EVO_CORE_PATH . 'vendor/autoload.php')) {
        return null;
    }

    require_once EVO_CORE_PATH . 'functions/laravel.php';
    require_once EVO_CORE_PATH . 'vendor/autoload.php';
    require_once EVO_CORE_PATH . 'src/Services/MySqlBackupClient.php';

    return \EvolutionCMS\Services\MySqlBackupClient::capabilityWarning($pdo, databaseHostParts($host) + [
        'database' => $database,
        'username' => $username,
        'password' => $password,
        'prefix' => $prefix,
    ]);
}

function dbConnect(string $driver, string $host, $db, ?string $user = null, ?string $password = null, ?array $pdoOptions = null) {
    if ($driver === 'sqlite') {
        $dbh = new PDO('sqlite:' . EVO_CORE_PATH . "database/$db.sqlite", null, null, $pdoOptions);
    } else {
        $dbh = new PDO(databaseDsn($driver, $host, $driver === 'pgsql' ? $db : null), $user, $password, $pdoOptions);
    }
    return $dbh;
}

/**
 * @throws InvalidArgumentException For anything but a name below core/database: an absolute path or
 *         "../" would open the database of another site on the host.
 */
function sqliteDbNameToPath(string $name) {
    $name = validateDbName($name, 'sqlite');

    return EVO_CORE_PATH . 'database' . DIRECTORY_SEPARATOR . "$name.sqlite";
}

function sqliteDbPathToName(string $path) {
    return str_replace('.sqlite', '',
        str_replace(EVO_CORE_PATH . 'database' . DIRECTORY_SEPARATOR, '', $path));
}

function install_sessionCheck()
{
    global $_lang;

        // session loop-back tester
    if (!isset($_GET['action']) || $_GET['action'] !== 'mode') {
        if (!isset($_SESSION['test']) || $_SESSION['test'] != 1) {
            echo '
<html>
<head>
    <title>Install Problem</title>
    <style type="text/css">
       *{margin:0;padding:0}
       body{margin:150px;background:#eee;}
       .install{padding:10px;border:3px solid #ffc565;background:#ffddb4;margin:0 auto;text-align:center;}
       p{ margin:20px 0; }
       a{margin-top:30px;padding:5px;}
    </style>
</head>
<body>
    <div class="install">
       <p>' . $_lang["session_problem"] . '</p>
       <p><a href="./">' . $_lang["session_problem_try_again"] . '</a></p>
    </div>
</body>
</html>';
            exit;
        }
    }
}

function csrfNonce()
{
    return $GLOBALS['csrfNonce'] ?? $GLOBALS['csrfNonce'] = bin2hex(random_bytes(16));
}

/**
 * @param  string  $src
 * @param  array  $ph
 * @param  string  $left
 * @param  string  $right
 * @return string
 */
function parse($src, $ph, $left = '[+', $right = '+]')
{
    foreach ($ph as $k => $v) {
        $k = $left . $k . $right;
        $src = str_replace($k, $v, $src);
    }

    return $src;
}

function validateDbType($type)
{
    if (!in_array($type, ['pgsql', 'sqlite', 'mysql'])) {
        throw new InvalidArgumentException("Database type should be pgsql, sqlite or mysql");
    }
    return $type;
}


function validateDbName($name, $type = '')
{
    $name = trim($name ?? '', ' `');
    if (strlen($name) === 0) {
        throw new InvalidArgumentException("Database name should not be empty");
    }
    if (strlen($name) >= 64) {
        throw new InvalidArgumentException("Database name should be shorter than 64 characters");
    }
    // The name is spliced into CREATE DATABASE and the config file. preg_match() returns 0, not
    // false, for a mismatch, so the old "=== false" test let everything through.
    // SQLite names a file below core/database, which may sit in a folder of its own (a mounted volume).
    if ($type === 'sqlite' && preg_match('~^[A-Za-z0-9_$-]+(?:/[A-Za-z0-9_$-]+)*$~', $name) === 1) {
        return $name;
    }
    if ($type === 'sqlite') {
        throw new InvalidArgumentException("SQLite database name should be a file name below core/database:"
            . " letters, numbers, dashes, dollar signs and underscores, folders split by /, not a path");
    }
    if (preg_match('/^[A-Za-z0-9_$-]+$/', $name) !== 1) {
        throw new InvalidArgumentException("Database name should contain only letters, numbers, dashes,"
            . " dollar signs and underscores");
    }
    return $name;
}

function validateDbCollation($collation)
{
    $collation = trim($collation ?? '');
    // Also spliced into CREATE DATABASE, unquoted on MySQL. "@" covers PostgreSQL locale
    // modifiers such as sr_RS@latin.
    if (preg_match('/^(?:[A-Za-z][A-Za-z0-9_.@-]{0,63})?$/', $collation) !== 1) {
        throw new InvalidArgumentException("Database collation should begin with letter and contain only letters,"
            . " numbers, dots, dashes, at signs and underscores");
    }
    return $collation;
}

function validateDbUser($username, $type)
{
    $username = trim($username ?? '');
    if ($type === 'sqlite' && empty($username)) {
        return $username;
    }
    if (preg_match('/^[a-zA-Z][a-zA-Z0-9_]+$/', $username) !== 1) {
        throw new InvalidArgumentException("Database user should begin with letter and contain only letters,"
            . " numbers, and underscores");
    };
    return $username;
}

function validateDbPassword($password, $type)
{
    $password = trim($password ?? '');
    if ($type === 'sqlite' && empty($password)) {
        return $password;
    }
    if (empty($password)) {
        throw new InvalidArgumentException("Database password should not be empty");
    }
    return $password;
}

function validateDbHost($host, $type)
{
    $host = trim($host ?? '');
    if ($type === 'sqlite' && empty($host)) {
        return $host;
    }
    $parts = databaseHostParts($host);
    if (!$ip = filter_var($parts['host'], FILTER_VALIDATE_IP)) {
        // Docker service names carry underscores, which the hostname filter refuses.
        $hostname = str_replace('_', '-', $parts['host']);
        if (filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw new InvalidArgumentException("Database host should be valid IP or hostname");
        }
    } else {
        $parts['host'] = $ip;
    }
    return $parts['host'] . ($parts['port'] !== null ? ':' . $parts['port'] : '');
}

function validateTablePrefix($prefix)
{
    $prefix = trim((string) ($prefix ?? ''));
    if (preg_match('/^[a-zA-Z0-9_]{0,40}_?$/', $prefix) !== 1) {
        throw new InvalidArgumentException('Invalid table prefix');
    }
    return $prefix;
}

function validateAdminUsername($username)
{
    $username = trim($username);
    if (strlen($username) === 0 || strlen($username) >= 64 ||
        preg_match('/^[a-zA-Z][a-zA-Z0-9._-]{0,63}$/', $username) !== 1) {
        throw new InvalidArgumentException('Admin username should begin with letter and contain only letters,'
         . " numbers, dashes, dots and underscores");
    }
    return $username;
}

function validateAdminEmail($email)
{
    $email = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    if ($email === false) {
        throw new InvalidArgumentException('E-mail should be valid');
    }
    return $email;
}

function validateAdminPassword($password)
{
    $password = trim($password);
    if (strlen($password) < ADMIN_PASSWORD_MIN_LENGTH) {
        throw new InvalidArgumentException(adminPasswordMinLengthMessage());
    }
    return $password;
}

function validateLangCode($langCode)
{
    if (!in_array($langCode, explode(' ', 'az be bg cs da de en es evo-icon fi fr he it ja nl nn pl pt ru sv uk zh'))) {
        throw new InvalidArgumentException('Language code should be 2 characters lowercase');
    }
    return $langCode;
}

/**
 * Returns the extensions from the given list that are not loaded.
 *
 * get_loaded_extensions() reports names in PHP's own casing (Reflection, SimpleXML),
 * so the names are checked with the case-insensitive extension_loaded() instead.
 *
 * @param  array<string, bool>  $extensions  extension name => is mandatory
 * @return array<string, bool>
 */
function missingInstallExtensions(array $extensions): array
{
    return array_filter(
        $extensions,
        static fn ($name) => !extension_loaded((string) $name),
        ARRAY_FILTER_USE_KEY
    );
}

/**
 * @return array
 */
function ph($_lang, $moduleVersion, $evo_textdir, $evo_release_date)
{
    $ph = [];
    $ph['pagetitle'] = $_lang['modx_install'];
    $ph['textdir'] = $evo_textdir ? ' id="rtl"' : '';
    $ph['version'] = $moduleVersion;
    $ph['release_date'] = ($evo_textdir ? '&rlm;' : '') . $evo_release_date;
    $ph['footer1'] = $_lang['modx_footer1'];
    $ph['footer2'] = $_lang['modx_footer2'];
    $ph['current_year'] = date('Y');
    $ph['vendor_link_tag'] = '<a href="https://evo.im/">Evolution CMS</a>';
    $ph['csrf_nonce'] = csrfNonce();

    return $ph;
}

/**
 * @deprecated config.inc.php was split to Laravel configs
 * @return int
 */
function get_installmode()
{
    global $base_path, $database_server, $database_user, $database_password, $database_name, $table_prefix;

    $conf_path = "{$base_path}manager/includes/config.inc.php";
    if (!is_file($conf_path)) {
        $installmode = 0;
    } elseif (isset($_POST['installmode'])) {
        $installmode = $_POST['installmode'];
    } else {
        include_once("{$base_path}manager/includes/config.inc.php");

        if (!isset($database_name) || empty($database_name)) {
            $installmode = 0;
        } else {
            try {
                $conn = new PDO(databaseDsn('mysql', $database_server), $database_user, $database_password);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                $_SESSION['database_server'] = $database_server;
                $_SESSION['database_user'] = $database_user;
                $_SESSION['database_password'] = $database_password;

                $database_name = trim($database_name, '` ');

                $rs = $conn->exec("USE `$database_name`");
            } catch (PDOException $e) {
                $rs = false;
            }

            if ($rs !== false) {
                $_SESSION['table_prefix'] = $table_prefix;
                $_SESSION['database_collation'] = 'utf8mb4_general_ci';

                $tbl_system_settings = "`{$database_name}`.`{$table_prefix}system_settings`";

                try {
                    $stmt = $conn->query("SELECT setting_value FROM {$tbl_system_settings} WHERE setting_name='settings_version'");
                    if ($stmt) {
                        $row = $stmt->fetch(PDO::FETCH_ASSOC);
                        $settings_version = $row['setting_value'] ?? '';
                    } else {
                        $settings_version = '';
                    }
                } catch (PDOException $e) {
                    $settings_version = '';
                }

                if (empty($settings_version)) {
                    $installmode = 0;
                } else {
                    $installmode = 1;
                }
            } else {
                $installmode = 1;
            }
        }
    }
    return $installmode;
}

/**
 * @param  string  $install_language
 * @return string
 */
function getLangs($install_language)
{
    if ($install_language !== 'en' &&
        is_dir('../core/lang/' . $install_language)
    ) {
        $manager_language = $install_language;
    } else {
        $manager_language = 'en';
    }
    $langs = [];
    if ($handle = opendir('../core/lang')) {
        while (false !== ($file = readdir($handle))) {
            if (is_dir('../core/lang/' . $file) && $file != '.' && $file != '..') {
                $langs[] = $file;
            }
        }
        closedir($handle);
    }
    sort($langs);
    $_ = [];
    foreach ($langs as $language) {
        $abrv_language = explode('.', $language);
        $selected = (strtolower($abrv_language[0]) == strtolower($manager_language)) ? ' selected' : '';
        $_[] = '<option value="' . $abrv_language[0] . '" ' . $selected . '>' . strtoupper($abrv_language[0]) . '</option>';
    }
    return implode("\n", $_);
}

/**
 * Existing installs may carry a single synthetic baseline row instead of the
 * full historical install migration list. Register those older migrations so
 * upgrade mode only runs genuinely new schema changes.
 */
function bootstrapInstallMigrationHistory(string $migrationsPath, string $baselineMigration = '2025_12_25_000000_initial_schema'): int
{
    if (!class_exists(\Illuminate\Support\Facades\DB::class) ||
        !class_exists(\Illuminate\Support\Facades\Schema::class)
    ) {
        return 0;
    }

    // Up to 3.5.9 the installer logged in migrations_install. Its rows come over before anything
    // reads the log, and a failure stops the update: without them the install chain runs again.
    $repository = app('migration.repository');
    $log = 'migrations';
    if ($repository instanceof \EvolutionCMS\Support\MigrationRepository) {
        $repository->importInstallerLog();
        $log = $repository->getTable();
    }

    try {
        if (!\Illuminate\Support\Facades\Schema::hasTable($log) ||
            !\Illuminate\Support\Facades\Schema::hasTable('active_user_locks')
        ) {
            return 0;
        }

        $registered = \Illuminate\Support\Facades\DB::table($log)
            ->pluck('migration')
            ->all();

        if (!in_array($baselineMigration, $registered, true)) {
            return 0;
        }

        $historical = [];
        foreach (glob(rtrim($migrationsPath, '/') . '/*.php') as $migrationFile) {
            $migration = basename($migrationFile, '.php');
            if (strcmp($migration, $baselineMigration) < 0 && !in_array($migration, $registered, true)) {
                $historical[] = $migration;
            }
        }

        if ($historical === []) {
            return 0;
        }

        sort($historical);
        $rows = array_map(static function ($migration) {
            return [
                'migration' => $migration,
                'batch' => \EvolutionCMS\Support\MigrationRepository::BASELINE_BATCH,
            ];
        }, $historical);

        \Illuminate\Support\Facades\DB::table($log)->insert($rows);

        return count($historical);
    } catch (\Throwable $exception) {
        return 0;
    }
}

function sortItem($array = [], $order = 'utf8mb4,utf8')
{
    $rs = ['recommend' => ''];
    $order = explode(',', $order);
    foreach ($order as $v) {
        foreach ($array as $name => $sel) {
            if (strpos($name, $v) !== false) {
                $rs[$name] = $array[$name];
                unset($array[$name]);
            }
        }
    }
    $rs['unrecommend'] = '';
    return $rs + $array;
}

/**
 * @param  array  $presets
 * @return string
 */
function getTemplates($presets = [])
{
    if (empty($presets)) {
        return '';
    }
    $selectedTemplates = isset($_POST['template']) ? $_POST['template'] : [];
    $tpl = '<label><input type="checkbox" name="template[]" value="[+i+]" class="[+class+]" [+checked+] />[%install_update%] <span class="comname">[+name+]</span> - [+desc+]</label><hr />';
    $_ = [];
    $i = 0;
    $ph = [];
    foreach ($presets as $preset) {
        $ph['i'] = $i;
        $ph['name'] = isset($preset[0]) ? $preset[0] : '';
        $ph['desc'] = isset($preset[1]) ? $preset[1] : '';
        $ph['class'] = !in_array('sample', $preset[6]) ? 'toggle' : 'toggle demo';
        $ph['checked'] = in_array($i, $selectedTemplates) || (!isset($_POST['options_selected'])) ? 'checked' : '';
        $_[] = parse($tpl, $ph);
        $i++;
    }
    return (0 < count($_)) ? '<h3>[%templates%]</h3>' . implode("\n", $_) : '';
}

/**
 * @param  array  $presets
 * @return string
 */
function getTVs($presets = [])
{
    if (empty($presets)) {
        return '';
    }
    $selectedTvs = isset($_POST['tv']) ? $_POST['tv'] : [];
    $tpl = '<label><input type="checkbox" name="tv[]" value="[+i+]" class="[+class+]" [+checked+] />[%install_update%] <span class="comname">[+name+]</span> - [+alterName+] <span class="description">([+desc+])</span></label><hr />';
    $_ = [];
    $i = 0;
    $ph = [];
    foreach ($presets as $preset) {
        $ph['i'] = $i;
        $ph['name'] = $preset[0];
        $ph['alterName'] = $preset[1];
        $ph['desc'] = $preset[2];
        $ph['class'] = !in_array('sample', $preset[12]) ? 'toggle' : 'toggle demo';
        $ph['checked'] = in_array($i, $selectedTvs) || (!isset($_POST['options_selected'])) ? 'checked' : '';
        $_[] = parse($tpl, $ph);
        $i++;
    }
    return (0 < count($_)) ? '<h3>[%tvs%]</h3>' . implode("\n", $_) : '';
}

/**
 * display chunks
 *
 * @param  array  $presets
 * @return string
 */
function getChunks($presets = [])
{
    if (empty($presets)) {
        return '';
    }
    $selected = isset($_POST['chunk']) ? $_POST['chunk'] : [];
    $tpl = '<label><input type="checkbox" name="chunk[]" value="[+i+]" class="[+class+]" [+checked+] />[%install_update%] <span class="comname">[+name+]</span> - [+desc+]</label><hr />';
    $_ = [];
    $i = 0;
    $ph = [];
    foreach ($presets as $preset) {
        $ph['i'] = $i;
        $ph['name'] = $preset[0];
        $ph['desc'] = $preset[1];
        $ph['class'] = !in_array('sample', $preset[5]) ? 'toggle' : 'toggle demo';
        $ph['checked'] = in_array($i, $selected) || (!isset($_POST['options_selected'])) ? 'checked' : '';
        $_[] = parse($tpl, $ph);
        $i++;
    }
    return (0 < count($_)) ? '<h3>[%chunks%]</h3>' . implode("\n", $_) : '';
}

/**
 * display modules
 *
 * @param  array  $presets
 * @return string
 */
function getModules($presets = [])
{
    if (empty($presets)) {
        return '';
    }
    $selected = isset($_POST['module']) ? $_POST['module'] : [];
    $tpl = '<label><input type="checkbox" name="module[]" value="[+i+]" class="[+class+]" [+checked+] />[%install_update%] <span class="comname">[+name+]</span> - [+desc+]</label><hr />';
    $_ = [];
    $i = 0;
    $ph = [];
    foreach ($presets as $preset) {
        $ph['i'] = $i;
        $ph['name'] = $preset[0];
        $ph['desc'] = $preset[1];
        $ph['class'] = !in_array('sample', $preset[7]) ? 'toggle' : 'toggle demo';
        $ph['checked'] = in_array($i, $selected) || (!isset($_POST['options_selected'])) ? 'checked' : '';
        $_[] = parse($tpl, $ph);
        $i++;
    }
    return (0 < count($_)) ? '<h3>[%modules%]</h3>' . implode("\n", $_) : '';
}

/**
 * display plugins
 *
 * @param  array  $presets
 * @return string
 */
function getPlugins($presets = [])
{
    if (!count($presets)) {
        return '';
    }
    $selected = isset($_POST['plugin']) ? $_POST['plugin'] : [];
    $tpl = '<label><input type="checkbox" name="plugin[]" value="[+i+]" class="[+class+]" [+checked+] />[%install_update%] <span class="comname">[+name+]</span> - [+desc+]</label><hr />';
    $_ = [];
    $i = 0;
    $ph = [];
    foreach ($presets as $preset) {
        $ph['i'] = $i;
        $ph['name'] = $preset[0];
        $ph['desc'] = $preset[1];
        if (is_array($preset[8])) {
            $ph['class'] = !in_array('sample', $preset[8]) ? 'toggle' : 'toggle demo';
        } else {
            $ph['class'] = 'toggle demo';
        }
        $ph['checked'] = in_array($i, $selected) || (!isset($_POST['options_selected'])) ? 'checked' : '';
        $_[] = parse($tpl, $ph);
        $i++;
    }
    return (0 < count($_)) ? '<h3>[%plugins%]</h3>' . implode("\n", $_) : '';
}

/**
 * display snippets
 *
 * @param  array  $presets
 * @return string
 */
function getSnippets($presets = [])
{
    if (!count($presets)) {
        return '';
    }
    $selected = isset($_POST['snippet']) ? $_POST['snippet'] : [];
    $tpl = '<label><input type="checkbox" name="snippet[]" value="[+i+]" class="[+class+]" [+checked+] />[%install_update%] <span class="comname">[+name+]</span> - [+desc+]</label><hr />';
    $_ = [];
    $i = 0;
    $ph = [];
    foreach ($presets as $preset) {
        $ph['i'] = $i;
        $ph['name'] = $preset[0];
        $ph['desc'] = $preset[1];
        $ph['class'] = !in_array('sample', $preset[5]) ? 'toggle' : 'toggle demo';
        $ph['checked'] = in_array($i, $selected) || (!isset($_POST['options_selected'])) ? 'checked' : '';
        $_[] = parse($tpl, $ph);
        $i++;
    }
    return (0 < count($_)) ? '<h3>[%snippets%]</h3>' . implode("\n", $_) : '';
}

function parse_docblock($element_dir, $filename)
{
    $params = [];
    $fullpath = $element_dir . '/' . $filename;
    if (is_readable($fullpath)) {
        $tpl = @fopen($fullpath, 'r');
        if ($tpl) {
            $params['filename'] = $filename;
            $docblock_start_found = false;
            $name_found = false;
            $description_found = false;

            while (!feof($tpl)) {
                $line = fgets($tpl);
                if (!$docblock_start_found) {
                        // find docblock start
                    if (strpos($line, '/**') !== false) {
                        $docblock_start_found = true;
                    }
                    continue;
                } elseif (!$name_found) {
                        // find name
                    $ma = null;
                    if (preg_match("/^\s+\*\s+(.+)/", $line, $ma)) {
                        $params['name'] = trim($ma[1]);
                        $name_found = !empty($params['name']);
                    }
                    continue;
                } elseif (!$description_found) {
                        // find description
                    $ma = null;
                    if (preg_match("/^\s+\*\s+(.+)/", $line, $ma)) {
                        $params['description'] = trim($ma[1]);
                        $description_found = !empty($params['description']);
                    }
                    continue;
                } else {
                    $ma = null;
                    if (preg_match("/^\s+\*\s+\@([^\s]+)\s+(.+)/", $line, $ma)) {
                        $param = trim($ma[1]);
                        $val = trim($ma[2]);
                        if (!empty($param) && !empty($val)) {
                            if ($param == 'internal') {
                                $ma = null;
                                if (preg_match("/\@([^\s]+)\s+(.+)/", $val, $ma)) {
                                    $param = trim($ma[1]);
                                    $val = trim($ma[2]);
                                }
                                if (empty($param)) {
                                    continue;
                                }
                            }
                            $params[$param] = $val;
                        }
                    } elseif (preg_match("/^\s*\*\/\s*$/", $line)) {
                        break;
                    }
                }
            }
            @fclose($tpl);
        }
    }
    return $params;
}

/**
 * parses a resource property string and returns the result as an array
 * duplicate of method in documentParser class
 *
 * @param  string  $propertyString
 * @return array
 */
function propertiesNameValue($propertyString)
{
    $parameter = [];
    if (!empty($propertyString)) {
        $tmpParams = explode('&', $propertyString);
        $countParams = count($tmpParams);
        for ($x = 0; $x < $countParams; $x++) {
            if (strpos($tmpParams[$x], '=', 0)) {
                $pTmp = explode('=', $tmpParams[$x]);
                $pvTmp = explode(';', trim($pTmp[1]));
                if ($pvTmp[1] == 'list' && $pvTmp[3] != '') {
                    $parameter[trim($pTmp[0])] = $pvTmp[3];
                } else {
                    if ($pvTmp[1] != 'list' && $pvTmp[2] != '') {
                        $parameter[trim($pTmp[0])] = $pvTmp[2];
                    }
                }
            }
        }
    }
    return $parameter;
}

/**
 * Property Update function
 *
 * @param  string  $new
 * @param  string  $old
 * @return string
 */
function propUpdate($new, $old)
{
    $newArr = parseProperties($new);
    $oldArr = parseProperties($old);
    foreach ($oldArr as $k => $v) {
        if (isset($v['0']['options'])) {
            $oldArr[$k]['0']['options'] = $newArr[$k]['0']['options'];
        }
    }
    $return = $oldArr + $newArr;
    $return = json_encode($return, JSON_UNESCAPED_UNICODE);
    $return = ($return !== '[]') ? $return : '';

    return $return;
}

/**
 * @param  string  $propertyString
 * @param  bool|mixed  $json
 * @return string|array
 */
function parseProperties($propertyString, $json = false)
{
    $propertyString = str_replace('{}', '', $propertyString);
    $propertyString = str_replace('} {', ',', $propertyString);

    if (empty($propertyString) || $propertyString == '{}' || $propertyString == '[]') {
        $propertyString = '';
    }

    $jsonFormat = isJson($propertyString, true);
    $property = [];
        // old format
    if ($jsonFormat === false) {
        $props = explode('&', $propertyString);
        foreach ($props as $prop) {
            $prop = trim($prop);
            if ($prop === '') {
                continue;
            }

            $arr = explode(';', $prop);
            if (!is_array($arr)) {
                $arr = [];
            }
            $key = explode('=', isset($arr[0]) ? $arr[0] : '');
            if (!is_array($key) || empty($key[0])) {
                continue;
            }

            $property[$key[0]]['0']['label'] = isset($key[1]) ? trim($key[1]) : '';
            $property[$key[0]]['0']['type'] = isset($arr[1]) ? trim($arr[1]) : '';
            switch ($property[$key[0]]['0']['type']) {
                case 'list':
                case 'list-multi':
                case 'checkbox':
                case 'radio':
                case 'menu':
                    $property[$key[0]]['0']['value'] = isset($arr[3]) ? trim($arr[3]) : '';
                    $property[$key[0]]['0']['options'] = isset($arr[2]) ? trim($arr[2]) : '';
                    $property[$key[0]]['0']['default'] = isset($arr[3]) ? trim($arr[3]) : '';
                    break;
                default:
                    $property[$key[0]]['0']['value'] = isset($arr[2]) ? trim($arr[2]) : '';
                    $property[$key[0]]['0']['default'] = isset($arr[2]) ? trim($arr[2]) : '';
            }
            $property[$key[0]]['0']['desc'] = '';

        }
        // new json-format
    } else {
        if (!empty($jsonFormat)) {
            $property = $jsonFormat;
        }
    }

    if ($json) {
        $property = json_encode($property, JSON_UNESCAPED_UNICODE);
    }
    $property = ($property !== '[]') ? $property : '';

    return $property;
}

/**
 * @param  string  $string
 * @param  bool  $returnData
 * @return bool|mixed
 */
function isJson($string, $returnData = false)
{
    $data = json_decode($string, true);
    return (json_last_error() == JSON_ERROR_NONE) ? ($returnData ? $data : true) : false;
}

/**
 * @param  string|int  $category
 * @param  SqlParser  $sqlParser
 * @return int
 */
function getCreateDbCategory($category)
{
    $category_id = 0;
    if (!empty($category)) {
        $categoryRecord = \EvolutionCMS\Models\Category::where('category', $category)->first();
        if (is_null($categoryRecord)) {
            $categoryRecord = \EvolutionCMS\Models\Category::firstOrCreate(['category' => $category]);
        }
        $category_id = $categoryRecord->getKey();
    }
    return $category_id;
}

/**
 * Remove installer Docblock only from components using plugin FileSource / fileBinding
 *
 * @param  string  $code
 * @param  string  $type
 * @return string
 */
function removeDocblock($code, $type)
{
    $cleaned = preg_replace("/^.*?\/\*\*.*?\*\/\s+/s", '', $code, 1);

        // Procedure taken from plugin.filesource.php
    switch ($type) {
        case 'snippet':
            $elm_name = 'snippets';
            $include = 'return require';
            $count = 47;
            break;

        case 'plugin':
            $elm_name = 'plugins';
            $include = 'require';
            $count = 39;
            break;

        default:
            return $cleaned;
    };
    if (substr(trim($cleaned), 0, $count) == $include . ' EVO_BASE_PATH.\'assets/' . $elm_name . '/') {
        return $cleaned;
    }

        // fileBinding not found - return code incl docblock
    return $code;
}

/**
 * RemoveFolder
 *
 * @param  string  $path
 * @return string
 */
function removeFolder($path)
{
    $dir = realpath($path);
    if (!is_dir($dir)) {
        return;
    }

    $it = new RecursiveDirectoryIterator($dir);
    $files = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->getFilename() === '.' || $file->getFilename() === '..') {
            continue;
        }
        if ($file->isDir()) {
            rmdir($file->getRealPath());
        } else {
            unlink($file->getRealPath());
        }
    }
    rmdir($dir);
}

/**
 * Gets the value of an environment variable.
 *
 * @param  string  $key
 * @param  mixed  $default
 * @return mixed
 */
if (!function_exists('env')) {
    function env($key, $default = null)
    {
        $value = getenv($key);

        if ($value === false) {
            return value($default);
        }

        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return;
        }

        if (($valueLength = strlen($value)) > 1 && $value[0] === '"' && $value[$valueLength - 1] === '"') {
            return substr($value, 1, -1);
        }

        return $value;
    }
}

/**
 * Return the default value of the given value.
 *
 * @param  mixed  $value
 * @return mixed
 */
if (!function_exists('value')) {
    function value($value)
    {
        return $value instanceof Closure ? $value() : $value;
    }
}

function seed($folder = 'install')
{
    $folder = $folder == 'update' ? 'update' : 'install';
    $namespace = 'EvolutionCMS\\Installer\\' . ($folder == 'update' ? 'Update\\' : 'Install\\');
    foreach (glob("../install/stubs/seeds/{$folder}/*.php") as $filename) {
        include_once $filename;
        $class = $namespace . basename($filename, '.php');
        if (class_exists($class) && is_subclass_of($class, 'Illuminate\\Database\\Seeder')) {
            \EvolutionCMS\Facades\Console::call('db:seed', ['--class' => '\\' . $class]);
        }
    }
}

/**
 * Make the ExecWithFallback classes loadable without the Composer autoloader.
 *
 * The CLI installer runs "composer update" before the core bootstraps, so the vendor autoloader
 * is not registered yet when the installer wants the package. Only its own PSR-4 directory is
 * mapped: requiring vendor/autoload.php that early would pull Laravel's helper files in over the
 * installer's own.
 *
 * @since 3.5.9
 * @return bool whether the package is available
 */
function loadExecWithFallback(): bool
{
    if (class_exists('ExecWithFallback\ExecWithFallback')) {
        return true;
    }

    $directory = EVO_CORE_PATH . 'vendor/rosell-dk/exec-with-fallback/src/';
    if (!is_file($directory . 'ExecWithFallback.php')) {
        return false;
    }

    spl_autoload_register(static function (string $class) use ($directory): void {
        if (strncmp($class, 'ExecWithFallback\\', 17) === 0) {
            $file = $directory . substr($class, 17) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });

    return class_exists('ExecWithFallback\ExecWithFallback');
}

/**
 * Bring back the packages core/custom/composer.json adds through the merge plugin.
 *
 * The files laid over the site (an archive, composer create-project, the manager's
 * update.php) bring their own composer.lock and vendor, which know nothing of these
 * packages, so after an update they were no longer autoloaded. Both installers run
 * this, the web one from a web request: it uses a Composer the shell can run, never
 * the FPM binary, and when it cannot restore them it answers with the command to run.
 *
 * The policy is make:site's (EvolutionCMS\Services\CustomComposerPackages): the
 * packages come back at the versions the last restore noted, and a dry run comes
 * first. Any other change it shows needs $allowChanges; the Composer of core/vendor,
 * however it was selected, never replaces the packages it runs on.
 *
 * @since 3.5.9
 * @param callable|null $run Runs a shell command: fn(string $command): array{0: int, 1: string}.
 * @param callable|null $discover Registers the providers of the restored packages.
 * @param array{command: string, standalone: bool}|null $composer The Composer to use; found when null.
 * @param bool $allowChanges Whether Composer may install other versions than the site ran.
 * @return array{packages: list<string>, restored: bool, command: string, output: string, consent: bool}
 *         restored is true when there was nothing to restore; command is what to run by hand otherwise;
 *         consent is true when only other versions than the site ran would restore them.
 */
function restoreCustomComposerPackages(?callable $run = null, ?callable $discover = null, ?array $composer = null, bool $allowChanges = false): array
{
    $packages = new \EvolutionCMS\Services\CustomComposerPackages(EVO_CORE_PATH);
    $constraints = $packages->constraints();
    $names = array_keys($constraints);
    $pins = $packages->pins($names, $packages->previousVersions($names), $constraints);
    $result = [
        'packages' => $names,
        'restored' => $names === [],
        'command' => installerRestoreCommand($pins),
        'output' => '',
        'consent' => false,
    ];
    if ($names === []) {
        return $result;
    }

    // The lock already holds every package (the update kept it): nothing to resolve.
    if ($pins === []) {
        $result['restored'] = $packages->installed($names);
        if (!$result['restored']) {
            $result['command'] = 'cd core && composer install --no-dev';
            $result['output'] = 'composer.lock lists the custom packages, but core/vendor does not have them.';
        }

        return $result;
    }

    $run ??= 'installerRunCommand';
    $composer ??= installerComposerCommand();
    if ($composer === null) {
        return $result;
    }

    installerComposerHome();

    [, $version] = $run($composer['command'] . ' --version --no-ansi 2>&1');
    $minimalChanges = preg_match('/Composer (?:version )?(\d+\.\d+\.\d+)/', (string) $version, $match) === 1
        && version_compare($match[1], \EvolutionCMS\Services\CustomComposerPackages::MINIMAL_CHANGES_SINCE, '>=');

    $plan = $packages->plan(
        static fn (string $command): array => $run($command),
        $composer['command'],
        $pins,
        $names,
        $minimalChanges,
        $allowChanges,
        !$composer['standalone']
    );
    if (!$plan['ok']) {
        $result['output'] = \EvolutionCMS\Services\CustomComposerPackages::describeRefusal(
            $plan,
            isset($GLOBALS['_lang']) && is_array($GLOBALS['_lang']) ? $GLOBALS['_lang'] : null
        );
        if ($plan['reason'] === 'changes') {
            // Running it by hand is the decision to accept other versions.
            $result['consent'] = true;
            $result['command'] = installerRestoreCommand(array_fill_keys($names, ''));
            $result['output'] .= "\nThe command below lets Composer choose the versions.";
        }

        return $result;
    }

    [$exitCode, $output] = $run($composer['command'] . ' update ' . $plan['arguments']
        . ' --working-dir=' . escapeshellarg(EVO_CORE_PATH) . ' 2>&1');
    $result['output'] = installerOutputTail((string) $output);
    if ((int) $exitCode === 0) {
        $discover ??= static function (): void {
            \EvolutionCMS\Facades\Console::call('package:discover');
        };
        $discover();
        $packages->recordInstalled($names);
        $result['restored'] = true;
    }

    return $result;
}

/**
 * What make:site does once the files of an update are in place: core/vendor from the new lock,
 * the classmap-authoritative autoloader rebuilt, the packages discovered.
 *
 * The manager's updater lays a source archive over the site, which carries no vendor directory: without
 * this the site keeps the dependencies and the classmap of the version it ran, and finds neither the new
 * packages nor the new classes of the core. A Composer that runs from core/vendor first proves with a dry
 * run that it replaces none of its own packages (CustomComposerPackages::planInstall()), as make:site does.
 *
 * @since 3.6.0
 * @param callable|null $run Runs a shell command: array{0: int, 1: string} exit code and output.
 * @param callable|null $discover Registers the providers of the installed packages.
 * @param array{command: string, standalone: bool}|null $composer The Composer to use; found when null.
 * @return array{installed: bool, command: string, output: string} command is what to run by hand when not installed.
 */
function installerInstallComposerDependencies(?callable $run = null, ?callable $discover = null, ?array $composer = null): array
{
    $result = ['installed' => false, 'command' => 'cd core && composer install --no-dev --classmap-authoritative', 'output' => ''];
    $run ??= 'installerRunCommand';
    $composer ??= installerComposerCommand();
    if ($composer === null) {
        $result['output'] = 'No Composer and no PHP command line binary to run the one in core/vendor were found.';

        return $result;
    }

    installerComposerHome();
    $workingDir = ' --working-dir=' . escapeshellarg(rtrim(EVO_CORE_PATH, '/\\'));
    if (!$composer['standalone']) {
        $plan = (new \EvolutionCMS\Services\CustomComposerPackages(EVO_CORE_PATH))
            ->planInstall(static fn (string $command): array => $run($command), $composer['command'], true);
        if (!$plan['ok']) {
            $result['output'] = \EvolutionCMS\Services\CustomComposerPackages::describeRefusal($plan);

            return $result;
        }
    }

    foreach ([\EvolutionCMS\Services\CustomComposerPackages::INSTALL_ARGUMENTS, \EvolutionCMS\Services\CustomComposerPackages::DUMP_AUTOLOAD_ARGUMENTS] as $arguments) {
        [$exitCode, $output] = $run($composer['command'] . ' ' . $arguments . $workingDir . ' 2>&1');
        if ((int) $exitCode !== 0) {
            $result['output'] = installerOutputTail((string) $output);

            return $result;
        }
    }

    $discover ??= static function (): void {
        \EvolutionCMS\Facades\Console::call('package:discover');
    };
    $discover();
    $result['installed'] = true;

    return $result;
}

/**
 * Why core/vendor cannot boot the code laid over it, or null when it can.
 *
 * The manager's updater lays a source archive over the site and keeps core/vendor: until Composer runs, the
 * site has the packages and the autoloader of the version it ran. An authoritative classmap finds no class the
 * new core added, and a package the new lock moved is still at its old version, so the new application cannot
 * boot. Read before it does, from the files alone.
 *
 * @since 3.6.0
 */
function installerDependenciesStale(string $corePath): ?string
{
    $composerDir = $corePath . 'vendor/composer/';
    if (!is_file($corePath . 'vendor/autoload.php') || !is_file($composerDir . 'installed.json')) {
        return 'core/vendor is missing.';
    }

    $installed = json_decode((string) file_get_contents($composerDir . 'installed.json'), true);
    $versions = [];
    foreach ((array) ($installed['packages'] ?? $installed ?? []) as $package) {
        if (is_array($package) && isset($package['name'])) {
            $versions[strtolower((string) $package['name'])] = installerPackageVersion($package);
        }
    }
    $lock = json_decode((string) @file_get_contents($corePath . 'composer.lock'), true);
    foreach ((array) ($lock['packages'] ?? []) as $package) {
        if (!is_array($package) || !isset($package['name'])) {
            continue;
        }
        $name = strtolower((string) $package['name']);
        $locked = installerPackageVersion($package);
        if (($versions[$name] ?? null) !== $locked) {
            return sprintf('core/vendor has %s %s, core/composer.lock wants %s.', $name, $versions[$name] ?? '(not installed)', $locked);
        }
    }

    // A classmap that is not authoritative still finds new classes through PSR-4.
    if (str_contains((string) @file_get_contents($composerDir . 'autoload_real.php'), 'setClassMapAuthoritative(true)')) {
        $classmap = (static fn (string $file) => include $file)($composerDir . 'autoload_classmap.php');
        foreach (installerCoreClasses($corePath . 'src') as $class) {
            if (!isset($classmap[$class])) {
                return "The classmap of core/vendor does not list $class.";
            }
        }
    }

    return null;
}

/**
 * A package's version as Composer installed it; a development branch moves with its commit.
 *
 * @since 3.6.0
 */
function installerPackageVersion(array $package): string
{
    $version = (string) ($package['version'] ?? '');
    if (str_starts_with($version, 'dev-') || str_ends_with($version, '-dev')) {
        $version .= '@' . ($package['source']['reference'] ?? $package['dist']['reference'] ?? '');
    }

    return $version;
}

/**
 * The classes of core/src (PSR-4 under EvolutionCMS\), as the classmap of a matching vendor lists them.
 *
 * @since 3.6.0
 * @return list<string>
 */
function installerCoreClasses(string $srcPath): array
{
    $srcPath = rtrim(str_replace('\\', '/', $srcPath), '/') . '/';
    $classes = [];
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($srcPath, \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php'
            || !preg_match('/^\s*(?:(?:final|abstract|readonly)\s+)*(?:class|interface|trait|enum)\s+\w+/m', (string) file_get_contents($file->getPathname()))) {
            continue;
        }
        $relative = substr(str_replace('\\', '/', $file->getPathname()), strlen($srcPath), -4);
        $classes[] = 'EvolutionCMS\\' . str_replace('/', '\\', $relative);
    }
    sort($classes);

    return $classes;
}

/**
 * The Composer helpers of core/src, loaded from the new source: the stale classmap of a site whose vendor
 * installerDependenciesStale() rejects may not list them, or list an older shape.
 *
 * @since 3.6.0
 */
function installerRequireComposerHelpers(): void
{
    if (!trait_exists(\EvolutionCMS\Traits\RunsComposerShell::class, false)) {
        require_once EVO_CORE_PATH . 'src/Traits/RunsComposerShell.php';
    }
    if (!class_exists(\EvolutionCMS\Services\CustomComposerPackages::class, false)) {
        require_once EVO_CORE_PATH . 'src/Services/CustomComposerPackages.php';
    }
}

/**
 * The Composer repair of a stale core/vendor, before the new application boots: the custom packages, then
 * the install and autoload rebuild of make:site. Nothing here loads the new core beyond the two Composer
 * helpers; discovery waits for the install step, which boots in a fresh request on the rebuilt autoloader.
 *
 * @since 3.6.0
 * @return array{customPackages: array, composerDependencies: array|null} composerDependencies is null when
 *         the custom packages were not restored, so the install did not run.
 */
function installerRepairDependencies(?callable $run = null, ?array $composer = null): array
{
    installerRequireComposerHelpers();
    $noDiscovery = static function (): void {
    };
    $customPackages = restoreCustomComposerPackages($run, $noDiscovery, $composer);

    return [
        'customPackages' => $customPackages,
        'composerDependencies' => $customPackages['restored']
            ? installerInstallComposerDependencies($run, $noDiscovery, $composer)
            : null,
    ];
}

/**
 * A web request rarely has HOME, which Composer needs; make:site uses the same folder.
 *
 * @since 3.6.0
 */
function installerComposerHome(): void
{
    if (getenv('COMPOSER_HOME') === false && getenv('HOME') === false) {
        putenv('COMPOSER_HOME=' . EVO_CORE_PATH . 'composer');
    }
}

/**
 * The restoring Composer command, as an operator types it in a terminal.
 *
 * @since 3.5.9
 * @param array<string, string> $pins Package name => version, '' when Composer chooses.
 * @return string
 */
function installerRestoreCommand(array $pins): string
{
    if ($pins === []) {
        return '';
    }

    $packages = [];
    foreach ($pins as $package => $version) {
        $version = \EvolutionCMS\Services\CustomComposerPackages::composerVersion((string) $version);
        $packages[] = $version !== '' ? $package . ':' . $version : $package;
    }

    return 'cd core && composer update ' . implode(' ', $packages) . ' --with-dependencies --no-dev';
}

/**
 * Run a shell command for the installer.
 *
 * @since 3.5.9
 * @return array{0: int, 1: string} Exit code and output; 1 when no way to start a process is enabled.
 */
function installerRunCommand(string $command): array
{
    if (!loadExecWithFallback()) {
        return [1, 'No way to start a process is enabled.'];
    }

    $output = [];
    $exitCode = 1;
    try {
        \ExecWithFallback\ExecWithFallback::exec($command, $output, $exitCode);
    } catch (\Throwable $exception) {
        $output = [$exception->getMessage()];
    }

    return [(int) $exitCode, implode("\n", (array) $output)];
}

/**
 * @since 3.5.9
 */
function installerOutputTail(string $output): string
{
    return implode("\n", array_slice(preg_split('/\r\n|\r|\n/', trim($output)) ?: [], -8));
}

/**
 * A Composer command the shell can run: the configured or system one, else the
 * PHP command line binary with the Composer that core/vendor ships.
 *
 * @since 3.5.9
 * @return array{command: string, standalone: bool}|null standalone is false whenever the command runs the copy in core/vendor.
 */
function installerComposerCommand(): ?array
{
    $resolver = new class {
        use \EvolutionCMS\Traits\RunsComposerShell;

        public function find(): ?string
        {
            return $this->resolveComposerBinaryCommand();
        }
    };
    // COMPOSER_BINARY or the PATH may lead to the copy in core/vendor too, so the
    // command itself is asked, not the way it was found.
    $packages = new \EvolutionCMS\Services\CustomComposerPackages(EVO_CORE_PATH);
    $composer = $resolver->find();
    if ($composer !== null) {
        return ['command' => $composer, 'standalone' => !$packages->isBundledComposer($composer)];
    }

    $bundled = EVO_CORE_PATH . 'vendor/bin/composer';
    if (!is_file($bundled)) {
        return null;
    }

    // Under FPM or mod_php PHP_BINARY is the server, not something that runs a script.
    $php = PHP_SAPI === 'cli' ? PHP_BINARY : '';
    foreach ([PHP_BINDIR . '/php', PHP_BINDIR . '/php.exe'] as $candidate) {
        if ($php === '' && is_file($candidate)) {
            $php = $candidate;
        }
    }

    return $php === '' ? null : ['command' => escapeshellarg($php) . ' ' . escapeshellarg($bundled), 'standalone' => false];
}

/**
 * Print a neutral info message (default color).
 *
 * Guarded because Laravel declares a global info() of its own. The installers load this file
 * before the core bootstraps, so this declaration normally wins and Laravel's guarded helper
 * stands down. Under the test harness the order is reversed - Composer maps Laravel's helpers
 * at autoload time - and an unguarded declaration here fatals the whole run.
 *
 * @param string $text Text to print.
 * @return void
 */
if (!function_exists('info')) {
    function info(string $text): void
    {
        echo $text . PHP_EOL;
    }
}

/**
 * Print a success message (bold green).
 *
 * @param string $text Text to print.
 * @return void
 */
function success(string $text): void
{
    echo ANSI_BOLD_GREEN . $text . ANSI_RESET . PHP_EOL;
}

/**
 * Print a warning message (default color).
 *
 * @param string $text Text to print.
 * @return void
 */
function warning(string $text): void
{
    echo ANSI_BOLD_YELLOW . $text . ANSI_RESET . PHP_EOL;
}

/**
 * Print an error message (bold red).
 *
 * @param string $text Text to print.
 * @return void
 */
function error(string $text): void
{
    echo ANSI_BOLD_RED . $text . ANSI_RESET . PHP_EOL;
}
