<?php

namespace App\Tests\Unit\Service;

use App\Service\BaseVersion;
use PHPUnit\Framework\TestCase;

final class BaseVersionTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/base-version-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        $file = $this->dir.'/VERSION';
        if (is_file($file)) {
            unlink($file);
        }
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
    }

    public function testReadsCommitCount(): void
    {
        file_put_contents($this->dir.'/VERSION', "755\n");

        self::assertSame('755', (new BaseVersion($this->dir))->current());
    }

    public function testReturnsNullWhenMissingOrInvalid(): void
    {
        self::assertNull((new BaseVersion($this->dir))->current());

        file_put_contents($this->dir.'/VERSION', "v1.0\n");
        self::assertNull((new BaseVersion($this->dir))->current());
    }
}
