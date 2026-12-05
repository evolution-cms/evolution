<?php
/**
 * Turns the database of an installed site into the kind an old site still runs on: every table
 * MyISAM with utf8mb3 text, as installers of older releases left them. upgrade-and-smoke.sh runs it
 * between installing the older release and copying this tree over it (EVO_DB_LEGACY=myisam), so the
 * migration chain meets the MyISAM key limit (1000 bytes) and a charset it did not choose.
 *
 * Usage: php legacy-myisam.php <site root>
 */
$root = rtrim($argv[1] ?? '', '/');
if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        $value = getenv($key);

        return $value === false ? $default : $value;
    }
}
$config = require $root . '/core/config/database/connections/default.php';
if (($config['driver'] ?? '') !== 'mysql') {
    fwrite(STDERR, 'legacy-myisam: mysql only, not ' . ($config['driver'] ?? '?') . PHP_EOL);
    exit(1);
}

$pdo = new PDO(
    'mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';dbname=' . $config['database'],
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$tables = $pdo->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND LEFT(TABLE_NAME, CHAR_LENGTH(?)) = ?");
$tables->execute([$config['prefix'], $config['prefix']]);
foreach ($tables->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $pdo->exec('ALTER TABLE `' . str_replace('`', '``', $table) . '` ENGINE=MyISAM, CONVERT TO CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci');
    echo '  MyISAM utf8mb3: ' . $table . PHP_EOL;
}
