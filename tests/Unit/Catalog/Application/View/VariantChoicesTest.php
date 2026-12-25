<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application\View;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\View\ProductIdentity;
use Yiggle\Hive\Catalog\Application\View\ProductListing;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ViewedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\Model\CompletenessScore;

/**
 * A shirt in Red and Blue, sizes S and M; Blue M does not exist and Red M is sold out.
 */
final class VariantChoicesTest extends TestCase
{
    public function testEveryValueOnceInTheOrderTheVariantsComeIn(): void
    {
        $choices = $this->shirt()->variantChoices();

        self::assertSame([['colour', 'Colour', ['Red', 'Blue']], ['size', 'Size', ['S', 'M']]], array_map(static fn (array $axis): array => [$axis['code'], $axis['label'], array_column($axis['options'], 'text')], $choices));
        self::assertSame([null, null], array_column($choices[0]['options'], 'variantId'), 'One value does not choose a size for the visitor.');
        self::assertSame([[
            'colour' => 'Red',
        ], [
            'colour' => 'Blue',
        ]], array_column($choices[0]['options'], 'chosen'));
        self::assertSame([false, false], array_column($choices[0]['options'], 'selected'));
        self::assertSame([true, false], array_column($choices[1]['options'], 'available'), 'Only red is made in M, and it is sold out.');
    }

    public function testOnceEveryPropertyIsChosenAValueLeadsToItsVariant(): void
    {
        [$colour, $size] = $this->shirt()->variantChoices(null, [
            'colour' => 'Red',
            'unknown' => 'X',
        ]);

        self::assertSame([true, false], array_column($colour['options'], 'selected'));
        self::assertSame([false, false], array_column($size['options'], 'selected'), 'No size is chosen yet.');
        self::assertSame(['red-s', 'red-m'], array_column($size['options'], 'variantId'));
        self::assertSame([null, null], array_column($colour['options'], 'variantId'), 'Changing the colour still leaves the size open.');
    }

    public function testAValueKeepsTheOtherValuesOfTheVariantShownWhileAVariantHasThem(): void
    {
        $shirt = $this->shirt();
        $redS = $shirt->variants[0];

        [$colour, $size] = $shirt->variantChoices($redS);

        self::assertSame(['red-s', 'blue-s'], array_column($colour['options'], 'variantId'));
        self::assertSame(['red-s', 'red-m'], array_column($size['options'], 'variantId'));
        self::assertSame([true, false], array_column($colour['options'], 'selected'));
        self::assertSame([true, false], array_column($size['options'], 'available'), 'Red M is sold out.');

        [, $sizeFromBlue] = $shirt->variantChoices($shirt->variants[2]);
        self::assertSame(['blue-s', null], array_column($sizeFromBlue['options'], 'variantId'), 'There is no Blue M: M is chosen and the colour is open again.');
        self::assertSame([
            'size' => 'M',
        ], $sizeFromBlue['options'][1]['chosen']);
    }

    public function testAVariantNotShownAndAnEmptyValueOfferNothing(): void
    {
        $shirt = $this->product([
            $this->variant('red-s', 'Red', 'S'),
            $this->variant('hidden', 'Green', 'S', enabled: false),
            $this->variant('no-colour', '', 'L'),
        ]);

        self::assertSame(['Red'], array_column($shirt->variantChoices()[0]['options'], 'text'));
        self::assertSame(['S', 'L'], array_column($shirt->variantChoices()[1]['options'], 'text'));
    }

    private function shirt(): ProductView
    {
        return $this->product([
            $this->variant('red-s', 'Red', 'S'),
            $this->variant('red-m', 'Red', 'M', available: false),
            $this->variant('blue-s', 'Blue', 'S'),
        ]);
    }

    /**
     * @param list<ProductView> $variants
     */
    private function product(array $variants): ProductView
    {
        // As on a real product: the properties variants differ in are held by the variants only.
        return new ProductView(new ProductIdentity('shirt', null, 'shirt', 'TS', true, ['colour', 'size']), 'en', new CompletenessScore(1, 1, true), [], $variants);
    }

    private function variant(string $id, string $colour, string $size, bool $available = true, bool $enabled = true): ProductView
    {
        return new ProductView(new ProductIdentity('shirt', $id, 'shirt', strtoupper($id), $enabled, ['colour', 'size']), 'en', new CompletenessScore(1, 1, true), [
            'colour' => new ViewedValue('colour', 'Colour', new PresentedValue($colour, $colour)),
            'size' => new ViewedValue('size', 'Size', new PresentedValue($size, $size)),
        ], [], new ProductListing($available));
    }
}
