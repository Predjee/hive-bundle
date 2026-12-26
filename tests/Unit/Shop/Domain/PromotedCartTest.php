<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Domain;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\Model\Promotion;
use Yiggle\Hive\Shop\Domain\OneMoreUnit;
use Yiggle\Hive\Shop\Domain\PromotedCart;
use Yiggle\Hive\Shop\Domain\PromotedUnits;
use Yiggle\Hive\Shop\Domain\UnitsInCart;

final class PromotedCartTest extends TestCase
{
    /**
     * @param list<string> $expected
     */
    #[TestWith([2, []])]
    #[TestWith([3, ['shirt 1 3 for 2']])]
    #[TestWith([7, ['shirt 2 3 for 2']])]
    public function testOneOfEveryThree(int $units, array $expected): void
    {
        self::assertSame($expected, $this->given([self::promotion('3 for 2', 3, 100)], [self::line('shirt', $units, 2000)]));
    }

    public function testProductsCountTogetherAndTheCheapestIsForLess(): void
    {
        self::assertSame(['socks 1 3 for 2'], $this->given([self::promotion('3 for 2', 3, 100)], [self::line('shirt', 2, 2000), self::line('socks', 2, 500)]));
        self::assertSame(['socks 1 3 for 2', 'shirt 1 3 for 2'], $this->given([self::promotion('3 for 2', 3, 100)], [self::line('shirt', 5, 2000), self::line('socks', 1, 500)]));
    }

    public function testOnlyWhatItCovers(): void
    {
        $socks = self::promotion('Second half price', 2, 50);
        $socks->cover(AgreementScope::Products, ['socks']);

        self::assertSame(['socks 1 Second half price'], $this->given([$socks], [self::line('shirt', 4, 2000), self::line('socks', 3, 500)]));
    }

    public function testAUnitCountsForOnePromotionAndTheBestGoesFirst(): void
    {
        $half = self::promotion('Second half price', 2, 50);
        $free = self::promotion('3 for 2', 3, 100);

        self::assertSame(['shirt 1 3 for 2', 'shirt 1 Second half price'], $this->given([$half, $free], [self::line('shirt', 5, 2000)]));
        self::assertSame(['shirt 1 Second half price'], $this->given([$half, $free], [self::line('shirt', 2, 2000)]));
    }

    public function testWhatIsFreeAlreadyGivesNothing(): void
    {
        self::assertSame([], $this->given([self::promotion('3 for 2', 3, 100)], [self::line('leaflet', 9, 0)]));
    }

    /**
     * @param list<string> $expected
     */
    #[TestWith([1, []])]
    #[TestWith([2, ['3 for 2']])]
    #[TestWith([3, []])]
    #[TestWith([5, ['3 for 2']])]
    public function testOneUnitShort(int $units, array $expected): void
    {
        $free = [self::promotion('3 for 2', 3, 100)];
        $names = static fn (array $promotions): array => array_map(static fn (Promotion $promotion): string => $promotion->getNames()->shownIn('en'), $promotions);

        self::assertSame($expected, $names(OneMoreUnit::gives($free, [self::line('shirt', $units, 2000)], ['shirt'])));
        self::assertSame([], $names(OneMoreUnit::gives($free, [self::line('shirt', $units, 2000)], [])), 'Not when there is no other one.');
    }

    public function testOneUnitMoreForAnotherPromotionThatSavesMore(): void
    {
        $half = self::promotion('Second half price', 2, 50);
        $free = self::promotion('3 for 2', 3, 100);

        self::assertSame([$free], OneMoreUnit::gives([$half, $free], [self::line('shirt', 2, 2000)], ['shirt']));
    }

    public function testItLastsFromItsBeginningToItsEnd(): void
    {
        $promotion = self::promotion('3 for 2', 3, 100);
        $promotion->last(new \DateTimeImmutable('2027-05-01'), new \DateTimeImmutable('2027-06-01'));

        self::assertSame([false, true, false], array_map(static fn (string $day): bool => $promotion->isOn(new \DateTimeImmutable($day)), ['2027-04-30', '2027-05-01', '2027-06-01']));
        self::assertFalse($promotion->hasTurned(new \DateTimeImmutable('2027-04-30')));
        self::assertTrue($promotion->hasTurned(new \DateTimeImmutable('2027-05-02')));
        $promotion->shown(new \DateTimeImmutable('2027-05-02'));
        self::assertFalse($promotion->hasTurned(new \DateTimeImmutable('2027-05-03')));
        self::assertTrue($promotion->hasTurned(new \DateTimeImmutable('2027-06-01')));
    }

    /**
     * @param list<Promotion>   $promotions
     * @param list<UnitsInCart> $lines
     *
     * @return list<string>
     */
    private function given(array $promotions, array $lines): array
    {
        return array_map(static fn (PromotedUnits $given): string => implode(' ', [$given->itemId, $given->units, $given->promotion->getNames()->first()]), PromotedCart::of($promotions, $lines));
    }

    private static function promotion(string $name, int $every, int $percent): Promotion
    {
        $promotion = new Promotion(Labels::of([
            'en' => $name,
        ]));
        $promotion->give($every, $percent);

        return $promotion;
    }

    private static function line(string $item, int $units, int $cents): UnitsInCart
    {
        return new UnitsInCart($item, $item, $units, new Money($cents, 'EUR'));
    }
}
