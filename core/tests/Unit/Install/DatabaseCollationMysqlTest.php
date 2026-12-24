<?php

use Symfony\Component\Process\Process;

it('tests the selected MySQL connection collation independently of the database default', function () {
    $server = parse_url('mysql://' . getenv('EVO_TEST_MYSQL'));
    $host = $server['host'] ?? '127.0.0.1';
    $port = $server['port'] ?? 3306;
    $user = urldecode($server['user'] ?? 'root');
    $password = urldecode($server['pass'] ?? '');
    $pdo = new PDO("mysql:host=$host;port=$port", $user, $password);
    $database = 'evo_collation_' . bin2hex(random_bytes(6));

    // The AJAX controller exits after each response. Keep credentials off the command line.
    $check = static function (string $collation, bool $list = false) use ($host, $port, $user, $password, $database): string {
        $process = new Process([PHP_BINARY, '-r', <<<'PHP'
            $_POST = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
            require 'functions.php';
            require 'lang/en.inc.php';
            if ($_POST['list']) {
                require 'controllers/connection/collation.php';
            } else {
                require 'controllers/connection/databasetest.php';
            }
            PHP], dirname(__DIR__, 4) . '/install/src');
        $process->setInput(json_encode([
            'database_type' => 'mysql', 'host' => "$host:$port", 'uid' => $user, 'pwd' => $password,
            'database_name' => $database, 'tableprefix' => 'evo_', 'installMode' => 0,
            'database_collation' => $collation, 'list' => $list,
        ], JSON_THROW_ON_ERROR));

        return $process->mustRun()->getOutput();
    };

    try {
        expect($check('utf8mb4_nonexistent_ci'))->toContain('id="database_fail"')->not->toContain('database_pass');
        expect($check('utf8mb4_unicode_ci'))->toContain('id="database_pass"');
        $pdo->exec("USE $database");
        expect($check('', list: true))->toContain('value="utf8mb4_unicode_ci"');
        expect($check('utf8mb4_unicode_ci'))->toContain('id="database_pass"')->not->toContain('database_warning');

        $defaults = ['utf8mb4_general_ci', 'latin1_swedish_ci'];
        if ($pdo->query("SHOW COLLATION WHERE Collation = 'uca1400_ai_ci'")->fetchColumn()) {
            // MariaDB exposes the shared name in SHOW COLLATION and a qualified database default.
            $defaults[] = 'utf8mb3_uca1400_ai_ci';
            expect($check('utf8mb4_uca1400_ai_ci'))->toContain('id="database_pass"', 'utf8mb4_uca1400_ai_ci');
        }
        foreach ($defaults as $default) {
            $pdo->exec("ALTER DATABASE $database COLLATE $default");
            if ($default === 'utf8mb3_uca1400_ai_ci') {
                expect($check('', list: true))->toContain('value="utf8mb4_uca1400_ai_ci"', 'value="utf8mb3_uca1400_ai_ci"')
                    ->not->toContain('value="uca1400_ai_ci"');
            }
            expect($check('utf8mb4_unicode_ci'))
                ->toContain('id="database_pass"', 'id="database_warning"', $default, 'utf8mb4_unicode_ci')
                ->not->toContain('database_fail');
            expect($pdo->query('SELECT DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE()')
                ->fetchColumn())->toBe($default);
        }

        expect($check('utf8mb4_nonexistent_ci'))->toContain('id="database_fail"')->not->toContain('database_pass');
        $pdo->exec('CREATE TABLE evo_site_content (id INT)');
        expect($check('utf8mb4_unicode_ci'))->toContain('id="database_fail"')->not->toContain('database_pass');
    } finally {
        $pdo->exec("DROP DATABASE IF EXISTS $database");
    }
})->skip(fn () => !getenv('EVO_TEST_MYSQL') || !extension_loaded('pdo_mysql'), 'needs pdo_mysql and EVO_TEST_MYSQL');
