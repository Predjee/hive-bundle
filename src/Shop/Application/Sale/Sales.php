<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Sale;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Feed\ItemFeedsInterface;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Domain\Model\Sale;
use Yiggle\Hive\Shop\Domain\Model\SaleValue;
use Yiggle\Hive\Shop\Domain\Repository\SaleRepositoryInterface;

/**
 * The sales of products. A product has one at a time, running or still to come.
 *
 * @internal
 */
final readonly class Sales
{
    public const string VALUE = 'shopSalePrice';

    public const string FROM = 'shopSaleFrom';

    public const string UNTIL = 'shopSaleUntil';

    public function __construct(
        private SaleRepositoryInterface $sales,
        private Prices $prices,
        private ItemFeedsInterface $feeds,
        private OfferChangesInterface $offers,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Running, or still to come.
     */
    public function open(string $productId): ?Sale
    {
        $last = $this->last($productId);

        return $last === null || $last->hasEnded($this->clock->now()) ? null : $last;
    }

    /**
     * Saving what is there already changes nothing, also after it ended.
     *
     * @throws SaleRefused
     */
    public function plan(string $productId, PlannedSale $planned): void
    {
        $now = $this->clock->now();
        $last = $this->last($productId);
        $from = $planned->from ?? ($last?->hasStarted($now) === true && ! $last->hasEnded($now) ? $last->getStartsAt() : $now);
        if ($planned->until !== null && $planned->until <= $from) {
            throw SaleRefused::at(self::UNTIL, 'until_before_from');
        }
        if ($last !== null && $last->getValue()->equals($planned->value) && $last->getEndsAt() === $planned->until && $last->getStartsAt() === $from) {
            return;
        }
        if ($planned->until !== null && $planned->until <= $now) {
            throw SaleRefused::at(self::UNTIL, 'until_past');
        }
        $this->guard($productId, $planned->value, $now);
        $this->replace($productId, $planned, $from, $now);
        $this->offers->changed($productId);
    }

    public function end(string $productId): void
    {
        $open = $this->open($productId);
        if ($open !== null) {
            $this->feeds->guard($productId, Prices::FIELD);
            $this->stop($open, $this->clock->now());
            $this->offers->changed($productId);
        }
    }

    /**
     * The amount or percentage as people type it, `9,95` or `20%`; null when it is neither.
     */
    public function read(string $entered): ?SaleValue
    {
        if (preg_match('/^(\d{1,2})\s*%$/D', trim($entered), $percent) === 1) {
            return (int) $percent[1] === 0 ? null : SaleValue::percentOff((int) $percent[1]);
        }
        $minor = $this->prices->read($entered);

        return $minor === null ? null : SaleValue::amount($minor);
    }

    public function write(SaleValue $value): string
    {
        return $value->percent === null ? $this->prices->currency->toDecimal((int) $value->amountMinor) : $value->percent . '%';
    }

    private function replace(string $productId, PlannedSale $planned, \DateTimeImmutable $from, \DateTimeImmutable $now): void
    {
        $open = $this->open($productId);
        if ($open !== null && $open->hasStarted($now) && $from <= $now && $open->getValue()->equals($planned->value)) {
            $open->until($planned->until);

            return;
        }
        if ($open !== null) {
            $this->stop($open, $now);
        }
        $sale = new Sale($productId, $this->prices->currency->code, $planned->value, max($from, $now), $planned->until);
        if ($sale->hasStarted($now)) {
            $sale->shown($now);
        }
        $this->sales->add($sale);
    }

    private function stop(Sale $sale, \DateTimeImmutable $now): void
    {
        if (! $sale->hasStarted($now)) {
            $this->sales->remove($sale);

            return;
        }
        $sale->until($now);
        $sale->shown($now);
    }

    /**
     * @throws SaleRefused
     */
    private function guard(string $productId, SaleValue $value, \DateTimeImmutable $now): void
    {
        $this->feeds->guard($productId, Prices::FIELD);
        $history = $this->prices->histories([$productId])[$productId];
        $prices = array_filter(array_map(static fn (string $itemId): ?int => $history->regular($itemId, $now)?->minor, [$productId, ...$history->itemIds()]), is_int(...));
        if ($prices === []) {
            throw SaleRefused::at(self::VALUE, 'no_price');
        }
        if ($value->amountMinor !== null && $value->amountMinor >= max($prices)) {
            throw SaleRefused::at(self::VALUE, 'not_lower');
        }
    }

    private function last(string $productId): ?Sale
    {
        $sales = $this->sales->ofProducts([$productId], $this->prices->currency->code)[$productId];

        return $sales === [] ? null : $sales[array_key_last($sales)];
    }
}
