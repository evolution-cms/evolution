<?php

namespace Tests\Unit\Install;

use Tests\TestCase;

final class PartialInstallConfigWriteStream
{
    public mixed $context;

    private int $writeCount = 0;

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        $this->writeCount++;

        return $this->writeCount === 1 ? min(2, strlen($data)) : 0;
    }

    public function stream_flush(): bool
    {
        return true;
    }

    public function stream_close(): void
    {
    }

    public function url_stat(): false
    {
        return false;
    }
}

require_once dirname(__DIR__, 4) . '/install/cli-install.php';

final class CliInstallTest extends TestCase
{
    private string $configPath;
    private bool $configExisted = false;
    private string $originalConfig = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configPath = dirname(__DIR__, 4) . '/core/config/database/connections/default.php';
        $this->configExisted = file_exists($this->configPath);

        if ($this->configExisted) {
            $this->originalConfig = (string) file_get_contents($this->configPath);
            @chmod($this->configPath, 0600);
        }
    }

    protected function tearDown(): void
    {
        if ($this->configExisted) {
            @chmod($this->configPath, 0600);
            file_put_contents($this->configPath, $this->originalConfig);
        } elseif (file_exists($this->configPath)) {
            @chmod($this->configPath, 0600);
            unlink($this->configPath);
        }

        parent::tearDown();
    }

    public function testCliTellsWhereConsoleCommandsTakeTheSiteUrlFrom(): void
    {
        ob_start();
        try {
            (new \InstallEvo([]))->printSiteUrlHint();
        } finally {
            $output = (string) ob_get_clean();
        }

        $this->assertStringContainsString('EVO_SITE_URL', $output);
        $this->assertStringContainsString('core/custom/.env', $output);
        $this->assertStringNotContainsString('<code>', $output);
    }

    public function testBothInstallersShowTheSiteUrlHintWithoutWritingTheEnvFile(): void
    {
        $root = dirname(__DIR__, 4);
        $cli = (string) file_get_contents($root . '/install/cli-install.php');
        foreach (['public function install()', 'public function update()'] as $method) {
            $body = substr($cli, strpos($cli, $method));
            $this->assertLessThan(strpos($body, '$this->checkRemoveInstall();'), strpos($body, '$this->printSiteUrlHint();'), $method);
        }

        $web = (string) file_get_contents($root . '/install/src/template/actions/install.php');
        $this->assertStringContainsString("<?= \$_lang['console_site_url_note'] ?>", $web);

        foreach (['install/cli-install.php', 'install/src/controllers/install.php', 'install/src/functions.php'] as $file) {
            $this->assertDoesNotMatchRegularExpression('~file_put_contents\([^;]*\.env~', (string) file_get_contents($root . '/' . $file), $file);
        }
    }

    public function testWriteConfigUsesTheProvidedDatabaseName(): void
    {
        $installer = new \InstallEvo([]);
        $installer->databaseServer = 'host.mysql.tools';
        $installer->databaseType = 'mysql';
        $installer->database = 'db_name';
        $installer->databaseUser = 'db_user';
        $installer->databasePassword = 'password';
        $installer->tablePrefix = 'evo_';
        $installer->database_charset = 'utf8mb4';
        $installer->database_collation = 'utf8mb4_unicode_520_ci';
        $installer->dbh = new class {
            public function getAttribute($attribute): string
            {
                return '8.0.36';
            }
        };

        $installer->writeConfig();

        $config = (string) file_get_contents($this->configPath);

        self::assertStringContainsString("'database' => env('DB_DATABASE', 'db_name')", $config);
        self::assertStringNotContainsString('[+database_name+]', $config);
        self::assertStringContainsString("'username' => env('DB_USERNAME', 'db_user')", $config);
    }

    public function testConfigWriterReturnsFalseWhenTheParentDirectoryDoesNotExist(): void
    {
        $path = sys_get_temp_dir() . '/evo-missing-' . uniqid('', true) . '/default.php';

        self::assertFalse(hasInstallConfigPermissions($path));
        self::assertFalse(writeInstallConfigFile($path, '<?php return [];'));
        self::assertFileDoesNotExist($path);
    }

    public function testConfigWriterWritesTheCompleteContents(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'evo-config-');
        self::assertIsString($path);
        $contents = "<?php\nreturn ['driver' => 'sqlite'];\n";

        try {
            self::assertTrue(hasInstallConfigPermissions(dirname($path) . '/evo-new-config-' . uniqid() . '.php'));
            self::assertTrue(hasInstallConfigPermissions($path));
            self::assertTrue(writeInstallConfigFile($path, $contents));
            self::assertSame($contents, file_get_contents($path));
            self::assertTrue(is_readable($path));
            self::assertTrue(is_writable($path));
        } finally {
            @chmod($path, 0600);
            @unlink($path);
        }
    }

    public function testConfigWriterRejectsAPartialWrite(): void
    {
        $scheme = 'evopartial' . bin2hex(random_bytes(4));
        self::assertTrue(stream_wrapper_register($scheme, PartialInstallConfigWriteStream::class));

        try {
            self::assertFalse(writeInstallConfigFile($scheme . '://default.php', 'generated config'));
        } finally {
            stream_wrapper_unregister($scheme);
        }
    }

    public function testCliWriteConfigThrowsWhenTheTargetCannotBeOpened(): void
    {
        $missingPath = sys_get_temp_dir() . '/evo-missing-' . uniqid('', true) . '/default.php';
        $installer = new class([], $missingPath) extends \InstallEvo {
            public function __construct(array $arguments, private readonly string $path)
            {
                parent::__construct($arguments);
            }

            protected function configFilePath(): string
            {
                return $this->path;
            }
        };
        $installer->databaseType = 'sqlite';
        $installer->database = 'evolution';
        $installer->tablePrefix = 'evo_';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to write the database configuration file');

        $installer->writeConfig();
    }

    /**
     * --database used to be joined to core/database unchecked: an absolute path nested a new file
     * below it, and "../" opened (and installed into) the sqlite database of another site.
     */
    public function testCliAsksAgainForASqliteNameThatLeavesCoreDatabase(): void
    {
        foreach (['/other/core/database/site', '../../../other/core/database/site', 'a/../../site'] as $path) {
            $installer = $this->installerAnswering('evolution');
            $installer->databaseType = 'sqlite';
            $installer->database = $path;

            ob_start();
            $installer->checkDatabase();
            $output = (string) ob_get_clean();

            $this->assertSame('evolution', $installer->database, $path);
            $this->assertSame(1, $installer->asked, $path);
            $this->assertStringContainsString('below core/database', $output, $path);
        }
    }

    public function testCliKeepsAValidDatabaseNameWithoutAsking(): void
    {
        foreach (['sqlite' => 'sites/evolution', 'mysql' => 'evo_site', 'pgsql' => 'evo-site'] as $type => $name) {
            $installer = $this->installerAnswering('unused');
            $installer->databaseType = $type;
            $installer->database = $name;

            $installer->checkDatabase();

            $this->assertSame($name, $installer->database, $type);
            $this->assertSame(0, $installer->asked, $type);
        }
    }

    private function installerAnswering(string $answer): \InstallEvo
    {
        return new class([], $answer) extends \InstallEvo {
            public int $asked = 0;

            public function __construct(array $arguments, private readonly string $answer)
            {
                parent::__construct($arguments);
            }

            public function ask(string $question, ?string $default = null): string
            {
                $this->asked++;

                return $this->answer;
            }
        };
    }
}
