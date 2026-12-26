<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Domain;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shop\Domain\AgreedPrices;
use Yiggle\Hive\Shop\Domain\AgreedStep;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;
use Yiggle\Hive\Shop\Domain\Model\Sale;
use Yiggle\Hive\Shop\Domain\Model\SaleValue;
use Yiggle\Hive\Shop\Domain\PriceHistory;

/**
 * A shirt of 20 euro.
 */
final class AgreedPricesTest extends TestCase
{
    private const string NOW = '2027-05-01';

    public function testTheLowestPriceWinsAndAgreementsDoNotAddUp(): void
    {
        $prices = [self::agreement([1, SaleValue::percentOff(10)]), self::agreement([1, SaleValue::amount(1500)]), self::agreement([1, SaleValue::amount(2500)])];

        self::assertSame([
            1 => 1500,
        ], $this->amounts($prices));
    }

    public function testMoreUnitsCostLessOnlyWhereThePriceGoesDown(): void
    {
        $prices = [self::agreement([1, SaleValue::percentOff(10)], [10, SaleValue::percentOff(20)]), self::agreement([5, SaleValue::amount(1900)], [50, SaleValue::amount(1000)])];

        self::assertSame([
            1 => 1800,
            10 => 1600,
            50 => 1000,
        ], $this->amounts($prices));
    }

    public function testASaleThatIsCheaperStays(): void
    {
        self::assertSame([
            1 => 1000,
        ], $this->amounts([self::agreement([1, SaleValue::percentOff(10)])], new Sale('shirt', 'EUR', SaleValue::percentOff(50), new \DateTimeImmutable('2027-04-01'), null)));
    }

    public function testAnAgreementIsAboutWhatItCovers(): void
    {
        $shoes = self::agreement([1, SaleValue::percentOff(10)]);
        $shoes->cover(AgreementScope::Collections, ['category-shoes']);
        $mugs = self::agreement([1, SaleValue::percentOff(20)]);
        $mugs->cover(AgreementScope::Products, ['mug']);

        self::assertSame([
            1 => 2000,
        ], $this->amounts([$shoes, $mugs]));
        self::assertSame([
            1 => 1800,
        ], $this->amounts([$shoes, $mugs], collections: ['category-shoes']));
    }

    public function testWhatIsNotForSaleHasNoAgreedPriceEither(): void
    {
        self::assertNull(new AgreedPrices([self::agreement([1, SaleValue::amount(100)])])->of(new PriceHistory('shirt', [], 30), 'shirt', 'shirt', new \DateTimeImmutable(self::NOW)));
    }

    /**
     * @param list<PriceAgreement> $agreements
     * @param list<string>         $collections
     *
     * @return array<int, int>|null
     */
    private function amounts(array $agreements, ?Sale $sale = null, array $collections = []): ?array
    {
        $history = new PriceHistory('shirt', [new Price('shirt', 'shirt', 'EUR', 2000, new \DateTimeImmutable('2027-01-01'))], 30, $sale === null ? [] : [$sale]);

        return new AgreedPrices($agreements, [
            'shirt' => $collections,
        ])->of($history, 'shirt', 'shirt', new \DateTimeImmutable(self::NOW))?->amounts();
    }

    /**
     * @param array{int, SaleValue} ...$steps
     */
    private static function agreement(array ...$steps): PriceAgreement
    {
        $agreement = new PriceAgreement('Wholesale', 'EUR');
        $agreement->charge(array_map(static fn (array $step): AgreedStep => new AgreedStep(...$step), array_values($steps)), 'EUR');

        return $agreement;
    }
}
