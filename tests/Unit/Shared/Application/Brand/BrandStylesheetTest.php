<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Application\Brand;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Brand\BrandStylesheet;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandFontFallback;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;

final class BrandStylesheetTest extends TestCase
{
    public function testTheDefaultsChangeNothing(): void
    {
        self::assertNull(BrandStylesheet::of(BrandDefaults::brand(), 'form-1'));
        self::assertNull(BrandStylesheet::of(BrandDefaults::brand()->withOverrides(new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex(BrandDefaults::COLORS['primary']),
        ])), 'form-1'));
    }

    public function testOnlyWhatDiffersIsWrittenWithWhatFollowsFromIt(): void
    {
        $brand = BrandDefaults::brand()->withOverrides(new BrandOverrides(
            [
                'primary' => BrandColor::fromHex('#0f766e'),
            ],
            radii: [
                'large' => 8,
                'small' => 2,
            ],
        ));

        $css = BrandStylesheet::of($brand, 'form-1')['css'] ?? '';

        self::assertStringStartsWith("[data-hive-brand=\"form-1\"][data-hive-brand] {\n", $css);
        self::assertStringContainsString('--hive-primary: #0f766e;', $css);
        self::assertStringContainsString('--hive-primary-dark: #0d6861;', $css);
        self::assertStringContainsString('--hive-primary-soft: rgba(15, 118, 110, 0.12);', $css);
        self::assertStringContainsString('--hive-radius-lg: 8px;', $css);
        self::assertStringContainsString('--hive-radius-xl: 12px;', $css);
        self::assertStringNotContainsString('--hive-text', $css);
        self::assertStringNotContainsString('--hive-radius-md', $css);
        self::assertStringNotContainsString('radius-sm', $css, 'The form has no small corners.');
    }

    public function testAHostedFontIsLoadedFromItsPublicFile(): void
    {
        $inter = BrandFont::hosted('inter', 'Inter', BrandFontFallback::SansSerif, '/fonts/inter.woff2', '/fonts/inter-bold.ttf');
        $brand = BrandDefaults::brand()->withOverrides(new BrandOverrides(headingFont: $inter));

        $css = BrandStylesheet::of($brand, 'form-1')['css'] ?? '';

        self::assertStringContainsString("src: url(\"/fonts/inter.woff2\") format(\"woff2\");\n    font-weight: 400;", $css);
        self::assertStringContainsString("src: url(\"/fonts/inter-bold.ttf\") format(\"truetype\");\n    font-weight: 700;", $css);
        self::assertStringContainsString('--hive-font-heading: "Inter", sans-serif;', $css);
        self::assertStringNotContainsString('--hive-font-body', $css);
    }

    public function testTheVersionFollowsTheBrandNotTheScope(): void
    {
        $brand = BrandDefaults::brand()->withOverrides(new BrandOverrides(colors: [
            'text' => BrandColor::fromHex('#111111'),
        ]));
        $other = BrandDefaults::brand()->withOverrides(new BrandOverrides(colors: [
            'text' => BrandColor::fromHex('#222222'),
        ]));

        self::assertSame(BrandStylesheet::of($brand, 'a')['version'] ?? null, BrandStylesheet::of($brand, 'b')['version'] ?? null);
        self::assertNotSame(BrandStylesheet::of($brand, 'a')['version'] ?? null, BrandStylesheet::of($other, 'a')['version'] ?? null);
    }

    public function testAScopeThatCouldBreakOutIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BrandStylesheet::of(BrandDefaults::brand(), 'a"] { } body { color: red');
    }
}
