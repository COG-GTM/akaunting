<?php

namespace Tests\Unit\Dependencies;

use PHPUnit\Framework\TestCase;

class NpmLockfileTest extends TestCase
{
    /**
     * node-tar < 8.0.0 is vulnerable to path traversal (CVE-2026-140238).
     */
    public function testLockfileHasNoVulnerableTar()
    {
        $lock = json_decode(file_get_contents(__DIR__ . '/../../../package-lock.json'), true);

        $this->assertIsArray($lock['packages'] ?? null, 'package-lock.json must be a lockfileVersion 2+ file');

        foreach ($lock['packages'] as $path => $package) {
            if (! preg_match('#(^|/)node_modules/tar$#', $path)) {
                continue;
            }

            $this->assertTrue(
                version_compare($package['version'], '8.0.0', '>='),
                "{$path} is tar {$package['version']}; CVE-2026-140238 is fixed in tar >= 8.0.0"
            );
        }
    }
}
