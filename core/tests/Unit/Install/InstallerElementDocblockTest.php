<?php

namespace Tests\Unit\Install;

use EvolutionCMS\Support\DocBlock;
use PHPUnit\Framework\TestCase;

final class InstallerElementDocblockTest extends TestCase
{
    private const HEADER = <<<'DOC'
/**
 * Sample element
 *
 * Sample description
 * @documentation https://example.test/docs
 * @reportissues https://example.test/issues
 * @lastupdate 2026-12-26
 * @author Sample author
 * @link https://example.test
 * @logo sample.svg
 */

DOC;

    public function testInlineMetadataAndCodeArePreserved(): void
    {
        $parser = new DocBlock();
        $expected = $parser->parseFromString(self::HEADER);
        foreach (['documentation', 'reportissues', 'lastupdate', 'author', 'link', 'logo'] as $key) {
            self::assertArrayHasKey($key, $expected);
        }

        foreach (['snippet', 'plugin', 'module'] as $type) {
            foreach (["return 'sample';", "echo 'sample';", "\$value = 1;\n/** Later comment */\nreturn \$value;"] as $body) {
                $code = self::HEADER . $body;
                $installed = DocBlock::withoutBindingDocblock($code, $type);
                self::assertSame($code, $installed);
                self::assertSame($expected, $parser->parseFromString($installed));
                self::assertSame($installed, DocBlock::withoutBindingDocblock($installed, $type));
            }
        }
    }

    public function testOnlyPlainFileBindingsLoseTheLeadingHeader(): void
    {
        foreach (['EVO_BASE_PATH', 'MODX_BASE_PATH'] as $constant) {
            foreach (['snippet' => 'return require', 'plugin' => 'require'] as $type => $require) {
                $body = "$require $constant.'assets/{$type}s/sample.php';\n";
                self::assertSame($body, DocBlock::withoutBindingDocblock(self::HEADER . $body, $type));
                self::assertSame($body, DocBlock::withoutBindingDocblock($body, $type));
                self::assertSame(self::HEADER . $body, DocBlock::withoutBindingDocblock(self::HEADER . $body, 'module'));
            }
        }
    }

    public function testUnrelatedCodeIsNeverRemoved(): void
    {
        $binding = "return require EVO_BASE_PATH.'assets/snippets/sample.php';";
        foreach ([
            "\$value = 1;\n" . self::HEADER . $binding,
            self::HEADER . "echo 'before';\n" . $binding,
            self::HEADER . $binding . "\nreturn 42;",
            self::HEADER . "return require EVO_BASE_PATH.'assets/plugins/sample.php';",
            self::HEADER . "return require EVO_BASE_PATH.'assets/snippets/' . \$filename;",
            self::HEADER . "/** An additional comment */\n" . $binding,
            "/* ordinary comment */\n" . self::HEADER . $binding,
            self::HEADER,
        ] as $code) {
            self::assertSame($code, DocBlock::withoutBindingDocblock($code, 'snippet'));
        }
    }

    public function testBothStoreProcessorsUseTheSharedRule(): void
    {
        $root = dirname(__DIR__, 4);
        foreach (['instprocessor-fast.php', 'instprocessor.php'] as $file) {
            $source = file_get_contents($root . '/assets/modules/store/installer/' . $file);
            foreach (['module', 'plugin', 'snippet'] as $type) {
                self::assertStringContainsString(
                    '$' . $type . " = \\EvolutionCMS\\Support\\DocBlock::withoutBindingDocblock($" . $type . ", '$type');",
                    $source
                );
            }
        }
        self::assertStringContainsString("include 'instprocessor-fast.php';", file_get_contents($root . '/assets/modules/store/installer/action.install.php'));
        self::assertStringContainsString('DocBlock::withoutBindingDocblock($code, $type)', file_get_contents($root . '/install/src/functions.php'));
    }
}
