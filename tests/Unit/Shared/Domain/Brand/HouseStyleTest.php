<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Domain\Brand;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandFontFallback;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

final class HouseStyleTest extends TestCase
{
    public function testWhatTheEditorSetComesBackAsOverrides(): void
    {
        $inter = BrandFont::hosted('inter', 'Inter', BrandFontFallback::SansSerif, '/fonts/inter.woff2');
        $houseStyle = new HouseStyle();
        $houseStyle->restyle(new BrandOverrides(
            [
                'primary' => BrandColor::fromHex('#0F766E'),
            ],
            $inter,
            null,
            [
                'medium' => 8,
            ],
            BrandLogo::fromMedia(12),
        ));

        $overrides = $houseStyle->overrides([
            'inter' => $inter,
        ]);

        self::assertSame('#0f766e', $overrides->colors['primary']->hex);
        self::assertSame($inter, $overrides->bodyFont);
        self::assertNull($overrides->headingFont);
        self::assertSame([
            'medium' => 8,
        ], $overrides->radii);
        self::assertSame(12, $overrides->logo?->mediaId);
    }

    public function testAnEmptyHouseStyleSetsNothing(): void
    {
        self::assertEquals(BrandOverrides::none(), new HouseStyle()->overrides(BrandFont::builtIn()));
    }

    public function testAFontNoLongerOfferedIsLeftOut(): void
    {
        $houseStyle = new HouseStyle();
        $houseStyle->restyle(new BrandOverrides(bodyFont: BrandFont::hosted('inter', 'Inter', BrandFontFallback::SansSerif, '/fonts/inter.woff2')));

        self::assertNull($houseStyle->overrides(BrandFont::builtIn())->bodyFont);
    }

    public function testALogoByPathBelongsInTheConfiguration(): void
    {
        $this->expectException(InvalidBrand::class);
        new HouseStyle()->restyle(new BrandOverrides(logo: BrandLogo::fromPath('/logo.svg')));
    }

    public function testARadiusAboveTheMaximumIsRefused(): void
    {
        $this->expectException(InvalidBrand::class);
        new HouseStyle()->restyle(new BrandOverrides(radii: [
            'large' => 41,
        ]));
    }
}
