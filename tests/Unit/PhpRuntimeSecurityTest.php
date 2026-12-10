<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class PhpRuntimeSecurityTest extends TestCase
{
    private const PHP2SHELL_MIN_PATCHED = [
        '8.2' => '8.2.35',
        '8.3' => '8.3.36',
        '8.4' => '8.4.27',
        '8.5' => '8.5.12',
    ];

    public function testBootstrapMinimumPhpExcludesPhp2ShellVulnerableVersions(): void
    {
        $this->assertTrue(defined('AKAUNTING_PHP'));
        $this->assertTrue(
            version_compare(AKAUNTING_PHP, '8.2.35', '>='),
            'AKAUNTING_PHP must be at least 8.2.35 to exclude EOL PHP 8.1 and unpatched 8.2 builds.'
        );
    }

    public function testComposerRequiresPatchedPhpVersion(): void
    {
        $composer = json_decode(file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('^8.2.35', $composer['require']['php'] ?? null);
        $this->assertSame('^8.2.35', $composer['repositories'][0]['package']['require']['php'] ?? null);
    }

    public function testCiMatrixDropsEolPhp81AndEnforcesPhp2ShellGate(): void
    {
        $workflow = file_get_contents(dirname(__DIR__, 2) . '/.github/workflows/tests.yml');

        $this->assertIsString($workflow);
        $this->assertStringNotContainsString("'8.1'", $workflow);
        $this->assertStringContainsString("php: ['8.2', '8.3']", $workflow);
        $this->assertStringContainsString('8.2.35', $workflow);
        $this->assertStringContainsString('8.3.36', $workflow);
    }

    public function testPleskPhpFinderDoesNotSelectEolPhpVersions(): void
    {
        $finder = file_get_contents(dirname(__DIR__, 2) . '/overrides/symfony/process/PhpExecutableFinder.php');

        $this->assertIsString($finder);
        $this->assertStringNotContainsString('/opt/plesk/php/8.0/bin/php', $finder);
        $this->assertStringNotContainsString('/opt/plesk/php/8.1/bin/php', $finder);
        $this->assertStringContainsString('/opt/plesk/php/8.3/bin/php', $finder);
        $this->assertStringContainsString('/opt/plesk/php/8.2/bin/php', $finder);
    }

    public function testActiveRuntimeIsPatchedAgainstPhp2Shell(): void
    {
        $branch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

        $this->assertArrayHasKey(
            $branch,
            self::PHP2SHELL_MIN_PATCHED,
            'Active PHP branch ' . $branch . ' (' . PHP_VERSION . ') is EOL/unsupported for PHP2Shell.'
        );

        $this->assertTrue(
            version_compare(PHP_VERSION, self::PHP2SHELL_MIN_PATCHED[$branch], '>='),
            sprintf(
                'Active PHP runtime %s is below the PHP2Shell patch floor %s (CVE-2026-109618 / CVE-2026-109619).',
                PHP_VERSION,
                self::PHP2SHELL_MIN_PATCHED[$branch]
            )
        );
    }
}
