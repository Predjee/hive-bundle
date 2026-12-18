<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\File;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Infrastructure\File\PublicFiles;

final class PublicFilesTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/hive-public-' . bin2hex(random_bytes(4));
        mkdir($this->projectDir . '/public/fonts', recursive: true);
        file_put_contents($this->projectDir . '/public/fonts/a.ttf', 'font');
        file_put_contents($this->projectDir . '/secret.txt', 'secret');
    }

    protected function tearDown(): void
    {
        @unlink($this->projectDir . '/public/fonts/a.ttf');
        @unlink($this->projectDir . '/secret.txt');
        @rmdir($this->projectDir . '/public/fonts');
        @rmdir($this->projectDir . '/public');
        @rmdir($this->projectDir);
    }

    public function testAFileUnderPublicIsRead(): void
    {
        self::assertSame('font', new PublicFiles($this->projectDir)->read('/fonts/a.ttf', 100));
    }

    public function testAPathOutsidePublicOrTooLargeIsNot(): void
    {
        $files = new PublicFiles($this->projectDir);

        self::assertNull($files->read('/../secret.txt', 100));
        self::assertNull($files->read('/fonts/missing.ttf', 100));
        self::assertNull($files->read('/fonts/a.ttf', 2));
        self::assertNull($files->read('/fonts', 100));
    }
}
