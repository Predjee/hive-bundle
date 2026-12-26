<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Domain;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\Model\Sale;
use Yiggle\Hive\Shop\Domain\Model\SaleValue;
use Yiggle\Hive\Shop\Domain\PriceHistory;

final class PriceHistoryTest extends TestCase
{
    public function testAVariantWithoutAPriceCostsWhatTheProductSays(): void
    {
        $history = $this->history(['shirt', 2000, '2027-01-01'], ['shirt-s', 1500, '2027-01-02'], ['shirt-s', null, '2027-01-05']);

        self::assertSame(2000, $history->of('shirt-m', $this->day('2027-01-03'))?->minor);
        self::assertSame(1500, $history->of('shirt-s', $this->day('2027-01-03'))?->minor);
        self::assertSame(2000, $history->of('shirt-s', $this->day('2027-01-06'))?->minor, 'Its own price ended.');
        self::assertNull($history->own('shirt-m', $this->day('2027-01-03')));
        self::assertNull($history->of('shirt-m', $this->day('2026-12-31')), 'No price yet: not for sale.');
    }

    public function testAPriceThatStartsLaterDoesNotCountYet(): void
    {
        $history = $this->history(['shirt', 2000, '2027-01-01'], ['shirt', 1800, '2027-02-01']);

        self::assertSame(2000, $history->of('shirt', $this->day('2027-01-31'))?->minor);
        self::assertSame(1800, $history->of('shirt', $this->day('2027-02-01'))?->minor);
    }

    public function testAReductionIsComparedWithTheLowestPriceOfThirtyDaysBeforeIt(): void
    {
        $history = $this->history(['shirt', 1000, '2027-01-01'], ['shirt', 2500, '2027-03-01'], ['shirt', 2000, '2027-03-10'], ['shirt', 2400, '2027-03-12'], ['shirt', 1500, '2027-04-05']);

        self::assertSame(2000, $history->before('shirt', $this->day('2027-04-20'))?->minor, 'Not the 24.00 just before it, nor the 10.00 of long ago.');
        self::assertNull($history->before('shirt', $this->day('2027-03-20')), 'It went up.');
    }

    public function testARaiseBeforeAReductionDoesNotMakeItLookLarger(): void
    {
        $history = $this->history(['shirt', 2000, '2027-01-01'], ['shirt', 3000, '2027-03-01'], ['shirt', 2000, '2027-03-08']);

        self::assertNull($history->before('shirt', $this->day('2027-03-09')));
    }

    public function testAFirstPriceIsNoReduction(): void
    {
        self::assertNull($this->history(['shirt', 2000, '2027-01-01'])->before('shirt', $this->day('2027-01-02')));
    }

    public function testASaleLowersTheProductAndItsVariantsForAWhile(): void
    {
        $history = $this->inSale([['shirt', 2000, '2027-01-01'], ['shirt-s', 1500, '2027-01-01'], ['shirt-m', 800, '2027-01-01']], [[SaleValue::amount(1000), '2027-03-01', '2027-03-08']]);

        self::assertSame(2000, $history->of('shirt', $this->day('2027-02-28'))?->minor);
        self::assertSame([1000, 1000, 800], array_map(fn (string $item): ?int => $history->of($item, $this->day('2027-03-01'))?->minor, ['shirt', 'shirt-s', 'shirt-m']), 'What is cheaper already keeps its price.');
        self::assertSame(2000, $history->before('shirt', $this->day('2027-03-02'))?->minor);
        self::assertSame(2000, $history->of('shirt', $this->day('2027-03-08'))?->minor);
        self::assertNull($history->before('shirt', $this->day('2027-03-09')), 'Back to its price is no reduction.');
    }

    public function testASecondSaleIsComparedWithTheFirst(): void
    {
        $history = $this->inSale([['shirt', 2000, '2027-01-01']], [[SaleValue::percentOff(25), '2027-03-01', '2027-03-08'], [SaleValue::percentOff(50), '2027-03-20', null]]);

        self::assertSame(1000, $history->of('shirt', $this->day('2027-03-21'))?->minor);
        self::assertSame(1500, $history->before('shirt', $this->day('2027-03-21'))?->minor, 'It cost 15.00 within the thirty days before.');
    }

    /**
     * @param list<array{string, ?int, string}>            $prices
     * @param list<array{SaleValue, string, string|null}> $sales
     */
    private function inSale(array $prices, array $sales): PriceHistory
    {
        return new PriceHistory(
            'shirt',
            array_map(fn (array $price): Price => new Price('shirt', $price[0], 'EUR', $price[1], $this->day($price[2])), $prices),
            30,
            array_map(fn (array $sale): Sale => new Sale('shirt', 'EUR', $sale[0], $this->day($sale[1]), $sale[2] === null ? null : $this->day($sale[2])), $sales),
        );
    }

    /**
     * @param array{string, ?int, string} ...$prices
     */
    private function history(array ...$prices): PriceHistory
    {
        return new PriceHistory('shirt', array_values(array_map(fn (array $price): Price => new Price('shirt', $price[0], 'EUR', $price[1], $this->day($price[2])), $prices)), 30);
    }

    private function day(string $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable($day);
    }
}
