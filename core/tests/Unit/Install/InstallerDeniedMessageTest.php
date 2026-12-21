<?php

namespace Tests\Unit\Install;

use PHPUnit\Framework\TestCase;

/**
 * The reply install/index.php gives once the site is installed and the browser holds no grant:
 * a plain-text 404 that explains how an administrator opens the installer, in the browser's language.
 */
final class InstallerDeniedMessageTest extends TestCase
{
    private const KEYS = [
        'installer_denied_title',
        'installer_denied_installed',
        'installer_denied_step_login',
        'installer_denied_step_manager',
        'installer_denied_step_reload',
        'installer_denied_other_session',
    ];

    private static function root(): string
    {
        return dirname(__DIR__, 4);
    }

    private static function load(string $locale): array
    {
        $_lang = [];
        require self::root() . '/install/src/lang/' . $locale . '.inc.php';

        return $_lang;
    }

    /**
     * Runs install/src/lang.php in a clean PHP process for the given Accept-Language header and
     * returns the denial lines it resolved.
     */
    private function resolve(string $acceptLanguage): array
    {
        $script = '<?php'
            . ' define("MGR_DIR", "manager");'
            . ' $_GET = $_POST = [];'
            . ' $_SERVER["HTTP_ACCEPT_LANGUAGE"] = ' . var_export($acceptLanguage, true) . ';'
            . ' require ' . var_export(self::root() . '/install/src/lang.php', true) . ';'
            . ' echo json_encode(array_intersect_key($_lang, array_flip(' . var_export(self::KEYS, true) . ')));';

        $tmp = tempnam(sys_get_temp_dir(), 'evo-lang-');
        file_put_contents($tmp, $script);
        try {
            $output = evoRunPhp($tmp);
        } finally {
            unlink($tmp);
        }

        $result = json_decode((string) $output, true);
        self::assertIsArray($result, 'lang.php failed: ' . $output);

        return $result;
    }

    public function testEveryInstallerLocaleTranslatesTheDenialAsPlainText(): void
    {
        $english = self::load('en');
        $locales = array_map(
            static fn(string $file): string => basename($file, '.inc.php'),
            glob(self::root() . '/install/src/lang/*.inc.php')
        );
        self::assertContains('ja', $locales);

        foreach ($locales as $locale) {
            $lang = self::load($locale);
            foreach (self::KEYS as $key) {
                self::assertArrayHasKey($key, $lang, "$locale/$key");
                $value = $lang[$key];
                self::assertIsString($value, "$locale/$key");
                self::assertNotSame('', trim($value), "$locale/$key");
                self::assertSame(1, preg_match('//u', $value), "$locale/$key UTF-8");
                // Sent as text/plain: markup or entities would be shown as typed.
                self::assertDoesNotMatchRegularExpression('/<[a-z\/]|&[a-z#0-9]+;/i', $value, "$locale/$key");
                if ($locale !== 'en') {
                    self::assertNotSame($english[$key], $value, "$locale/$key is untranslated");
                }
            }
        }
    }

    public function testDenialFollowsTheBrowserLanguage(): void
    {
        $japanese = $this->resolve('ja,en-US;q=0.7');
        self::assertSame(self::load('ja')['installer_denied_title'], $japanese['installer_denied_title']);
        self::assertSame(self::load('ja')['installer_denied_step_manager'], $japanese['installer_denied_step_manager']);

        $unknown = $this->resolve('xx');
        self::assertSame(self::load('en')['installer_denied_title'], $unknown['installer_denied_title']);
        self::assertCount(count(self::KEYS), $unknown);
    }

    public function testInstallerPrintsTheTranslatedDenial(): void
    {
        $source = (string) file_get_contents(self::root() . '/install/index.php');
        $start = strpos($source, 'if ($decision === InstallerCompletion::DENY)');
        self::assertNotFalse($start);
        $block = substr($source, $start, (int) strpos($source, 'exit;', $start) - $start);

        self::assertStringContainsString("header('HTTP/1.1 404 Not Found')", $block);
        self::assertStringContainsString("header('Content-Type: text/plain; charset=utf-8')", $block);
        self::assertStringContainsString("header('Vary: Accept-Language')", $block);
        foreach (self::KEYS as $key) {
            self::assertStringContainsString("\$_lang['$key']", $block);
        }
        self::assertStringNotContainsString('already installed', $block);
    }
}
