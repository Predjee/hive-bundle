<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Domain\Brand;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandColors;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;

final class BrandColorsTest extends TestCase
{
    public function testWithoutAnySourceTheDefaultsStay(): void
    {
        $colors = self::defaults();

        foreach (BrandColorRole::cases() as $role) {
            self::assertSame(BrandDefaults::COLORS[$role->value], $colors->get($role)->hex, $role->value);
        }
    }

    public function testADarkEnoughPrimaryIsItsOwnTextColour(): void
    {
        $colors = self::defaults()->with(self::colors(primary: '#0f766e'));

        self::assertSame('#0f766e', $colors->get(BrandColorRole::PrimaryText)->hex);
        self::assertSame('#ffffff', $colors->get(BrandColorRole::OnPrimary)->hex);
    }

    #[DataProvider('primaries')]
    public function testTheTextColourIsThePrimaryDarkenedUntilItReads(string $primary): void
    {
        $colors = self::defaults()->with(self::colors(primary: $primary));
        $text = $colors->get(BrandColorRole::PrimaryText);

        self::assertNotSame(BrandDefaults::COLORS['primary_text'], $text->hex);
        self::assertGreaterThanOrEqual(4.5, $text->contrastAgainst(BrandColor::fromHex('#ffffff')));
        self::assertGreaterThanOrEqual(4.5, $text->contrastAgainst($colors->get(BrandColorRole::Surface)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function primaries(): iterable
    {
        yield 'a pink at the edge' => ['#e61e50'];
        yield 'a light yellow' => ['#facc15'];
        yield 'white' => ['#ffffff'];
    }

    /**
     * The preview in the admin works with the same answers, see `tests/js/brand_preview.test.mjs`.
     */
    public function testTheAnswersThatThePreviewInTheAdminShares(): void
    {
        $cases = json_decode((string) file_get_contents(__DIR__ . '/../../../../Fixtures/brand-cases.json'), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($cases);
        foreach ($cases as $case) {
            $colors = self::defaults()->with(array_map(BrandColor::fromHex(...), array_intersect_key($case, array_flip(['primary', 'text', 'surface']))));

            self::assertTrue($colors->isLeftToPrimary(BrandColorRole::OnPrimary));
            self::assertFalse($colors->isLeftToPrimary(BrandColorRole::Text));
            self::assertSame([$case['onPrimary'], $case['primaryText']], [$colors->get(BrandColorRole::OnPrimary)->hex, $colors->get(BrandColorRole::PrimaryText)->hex], $case['primary']);
        }
    }

    public function testALightPrimaryCarriesDarkText(): void
    {
        $colors = self::defaults()->with(self::colors(primary: '#facc15'));

        self::assertSame(BrandDefaults::COLORS['text'], $colors->get(BrandColorRole::OnPrimary)->hex);
    }

    public function testARoleASourceSetIsNeverDerived(): void
    {
        $colors = self::defaults()
            ->with(self::colors(primary: '#e61e50', primaryText: '#123456'))
            ->with(self::colors(onPrimary: '#000000'));

        self::assertSame('#123456', $colors->get(BrandColorRole::PrimaryText)->hex);
        self::assertSame('#000000', $colors->get(BrandColorRole::OnPrimary)->hex);
    }

    public function testALaterPrimaryMovesTheDerivedColoursAlong(): void
    {
        $colors = self::defaults()->with(self::colors(primary: '#e61e50'))->with(self::colors(primary: '#0f766e'));

        self::assertSame('#0f766e', $colors->get(BrandColorRole::PrimaryText)->hex);
    }

    public function testTheDefaultPrimarySetAgainKeepsItsOwnPairing(): void
    {
        $colors = self::defaults()->with(self::colors(primary: BrandDefaults::COLORS['primary']));

        self::assertSame(BrandDefaults::COLORS['primary_text'], $colors->get(BrandColorRole::PrimaryText)->hex);
    }

    public function testAFullSetOfColoursDerivesNothing(): void
    {
        $colors = BrandColors::of(array_map(BrandColor::fromHex(...), [
            ...BrandDefaults::COLORS,
            'primary' => '#e61e50',
        ]));

        self::assertSame(BrandDefaults::COLORS['primary_text'], $colors->get(BrandColorRole::PrimaryText)->hex);
    }

    private static function defaults(): BrandColors
    {
        return BrandColors::defaults(array_map(BrandColor::fromHex(...), BrandDefaults::COLORS));
    }

    /**
     * @return array<string, BrandColor>
     */
    private static function colors(?string $primary = null, ?string $primaryText = null, ?string $onPrimary = null): array
    {
        return array_map(BrandColor::fromHex(...), array_filter([
            BrandColorRole::Primary->value => $primary,
            BrandColorRole::PrimaryText->value => $primaryText,
            BrandColorRole::OnPrimary->value => $onPrimary,
        ], static fn (?string $hex): bool => $hex !== null));
    }
}
