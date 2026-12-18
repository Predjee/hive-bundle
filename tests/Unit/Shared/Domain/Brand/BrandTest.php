<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Domain\Brand;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandColors;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandFontFallback;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadii;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

final class BrandTest extends TestCase
{
    public function testAColourIsStoredLowerCased(): void
    {
        self::assertSame('#a3c644', BrandColor::fromHex(' #A3C644 ')->hex);
    }

    #[DataProvider('notColours')]
    public function testOnlySixDigitHexIsAColour(string $value): void
    {
        $this->expectException(InvalidBrand::class);

        BrandColor::fromHex($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notColours(): iterable
    {
        yield 'name' => ['red'];
        yield 'short' => ['#fff'];
        yield 'with alpha' => ['#ffffff80'];
        yield 'injection' => ['#ffffff;background:url(x)'];
    }

    public function testEveryRoleNeedsAColour(): void
    {
        $this->expectExceptionMessage('The brand has no "danger" colour.');

        BrandColors::of(array_map(BrandColor::fromHex(...), array_diff_key(BrandDefaults::COLORS, [
            'danger' => true,
        ])));
    }

    public function testARadiusIsWholePixelsUpToForty(): void
    {
        self::assertSame(40, BrandRadii::of([
            ...BrandDefaults::RADII,
            'large' => 40,
        ])->get(BrandRadius::Large));

        $this->expectExceptionMessage('The "large" radius must be a whole number of pixels from 0 to 40.');
        BrandRadii::of([
            ...BrandDefaults::RADII,
            'large' => 41,
        ]);
    }

    public function testAHostedFontTakesOnlyPublicTtfOrWoff2Files(): void
    {
        $font = BrandFont::hosted('inter', 'Inter', BrandFontFallback::SansSerif, '/fonts/inter.woff2', '/fonts/inter-bold.ttf');

        self::assertSame(['/fonts/inter.woff2', '/fonts/inter-bold.ttf'], $font->files());
        self::assertSame('"Inter", sans-serif', $font->stack());

        $this->expectException(InvalidBrand::class);
        BrandFont::hosted('inter', 'Inter', BrandFontFallback::SansSerif, 'https://fonts.example.com/inter.woff2');
    }

    public function testAHostedFontCannotTakeABuiltInName(): void
    {
        $this->expectException(InvalidBrand::class);

        BrandFont::hosted(BrandFont::MODERN, 'Inter', BrandFontFallback::SansSerif, null);
    }

    public function testAFontFamilyCannotCloseTheDeclaration(): void
    {
        $this->expectException(InvalidBrand::class);

        BrandFont::hosted('inter', 'Inter"; color: red', BrandFontFallback::SansSerif, null);
    }

    public function testALogoIsAPublicPathOrAnHttpsUrl(): void
    {
        self::assertSame('/images/logo.svg', BrandLogo::fromPath('/images/logo.svg')->path);
        self::assertSame('https://cdn.example.com/logo.png', BrandLogo::fromPath('https://cdn.example.com/logo.png')->path);

        $this->expectException(InvalidBrand::class);
        BrandLogo::fromPath('javascript:alert(1)');
    }

    public function testOverridesKeepWhatTheyLeaveOut(): void
    {
        $brand = BrandDefaults::brand()->withOverrides(new BrandOverrides(
            colors: [
                'primary' => BrandColor::fromHex('#2563eb'),
            ],
            radii: [
                'small' => 2,
            ],
        ));

        self::assertSame('#2563eb', $brand->colors->get(BrandColorRole::Primary)->hex);
        self::assertSame(BrandDefaults::COLORS['text'], $brand->colors->get(BrandColorRole::Text)->hex);
        self::assertSame(2, $brand->radii->get(BrandRadius::Small));
        self::assertSame(BrandDefaults::RADII['large'], $brand->radii->get(BrandRadius::Large));
        self::assertSame(BrandFont::SYSTEM, $brand->typography->body->name);
    }

    public function testAFormMaySetOnlyItsPrimaryColourAndLogo(): void
    {
        $logo = BrandLogo::fromMedia(7);
        $form = new BrandOverrides(
            colors: [
                'primary' => BrandColor::fromHex('#2563eb'),
                'text' => BrandColor::fromHex('#000000'),
            ],
            bodyFont: BrandFont::builtIn()[BrandFont::CLASSIC],
            radii: [
                'small' => 0,
            ],
            logo: $logo,
        );

        self::assertEquals(new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex('#2563eb'),
        ], logo: $logo), $form->forOneForm());
    }

    public function testAnUnknownRoleIsRefused(): void
    {
        $this->expectExceptionMessage('"accent" is not a brand colour.');

        new BrandOverrides(colors: [
            'accent' => BrandColor::fromHex('#000000'),
        ]);
    }

    public function testAColourMixesTowardsAnother(): void
    {
        $slate = BrandColor::fromHex('#64748b');

        self::assertSame('#9aa5b4', $slate->mixedWith(BrandColor::fromHex('#ffffff'), 0.35)->hex);
        self::assertSame($slate->hex, $slate->mixedWith(BrandColor::fromHex('#ffffff'), 0)->hex);
        self::assertSame('#ffffff', $slate->mixedWith(BrandColor::fromHex('#ffffff'), 2)->hex);
        self::assertSame([100, 116, 139], $slate->channels());
    }
}
