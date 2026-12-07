<?php

namespace Tests\Unit\Dependencies;

use PHPUnit\Framework\TestCase;

class WsLockfileVersionTest extends TestCase
{
    /**
     * First patched ws release per major line for CVE-2026-140009.
     */
    private const FIXED_VERSIONS = [
        8 => '8.23.0',
        7 => '7.5.14',
        6 => '6.2.7',
        5 => '5.2.8',
    ];

    public function testLockedWsVersionsArePatchedForCve2026140009(): void
    {
        $lock = json_decode(file_get_contents(dirname(__DIR__, 3) . '/package-lock.json'), true, 512, JSON_THROW_ON_ERROR);

        $versions = [];

        foreach ($lock['packages'] as $path => $package) {
            if (preg_match('#(^|/)node_modules/ws$#', $path)) {
                $versions[$path] = $package['version'];
            }
        }

        $this->assertNotEmpty($versions, 'Expected ws in package-lock.json.');

        foreach ($versions as $path => $version) {
            $fixed = self::FIXED_VERSIONS[(int) $version] ?? null;

            $this->assertNotNull($fixed, "{$path} is ws {$version}, a major line with no CVE-2026-140009 fix.");
            $this->assertTrue(
                version_compare($version, $fixed, '>='),
                "{$path} is ws {$version}; CVE-2026-140009 is fixed in {$fixed}."
            );
        }
    }
}
