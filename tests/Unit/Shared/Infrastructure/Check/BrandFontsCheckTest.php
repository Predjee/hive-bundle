<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Infrastructure\Check\BrandFontsCheck;

final class BrandFontsCheckTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/hive-fonts-' . bin2hex(random_bytes(4));
        mkdir($this->projectDir . '/public/fonts', recursive: true);
        touch($this->projectDir . '/public/fonts/inter.woff2');
    }

    protected function tearDown(): void
    {
        @unlink($this->projectDir . '/public/fonts/inter.woff2');
        @rmdir($this->projectDir . '/public/fonts');
        @rmdir($this->projectDir . '/public');
        @rmdir($this->projectDir);
    }

    public function testWithoutOwnFontsThereIsNothingToCheck(): void
    {
        self::assertSame(CheckStatus::Skipped, $this->check([])->status);
    }

    public function testAFontFileThatExistsPasses(): void
    {
        self::assertSame(CheckStatus::Ok, $this->check([
            'inter' => '/fonts/inter.woff2',
        ])->status);
    }

    public function testAMissingFontFileIsReported(): void
    {
        $result = $this->check([
            'inter' => '/fonts/inter.woff2',
            'lora' => '/fonts/lora.ttf',
        ]);

        self::assertSame(CheckStatus::Error, $result->status);
        self::assertStringContainsString('/fonts/lora.ttf', $result->message);
        self::assertStringNotContainsString('inter', $result->message);
    }

    /**
     * @param array<string, string> $regularFiles by font name
     */
    private function check(array $regularFiles): \Yiggle\Hive\Shared\Application\Check\CheckResult
    {
        $fonts = array_map(static fn (string $file): array => [
            'family' => 'Family',
            'fallback' => 'sans-serif',
            'regular' => $file,
            'bold' => null,
        ], $regularFiles);

        return new BrandFontsCheck(new ConfiguredBrand([
            'colors' => [],
            'fonts' => $fonts,
            'typography' => [
                'body' => null,
                'heading' => null,
            ],
            'radii' => [],
            'logo' => [
                'path' => null,
                'alt' => '',
            ],
        ]), $this->projectDir)->check()[0];
    }
}
