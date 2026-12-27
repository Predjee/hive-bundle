<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Feed\ItemFeedsInterface;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\PriceHistory;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;

/**
 * What the products cost now, in the shop's currency.
 *
 * @internal
 */
final readonly class Prices
{
    /**
     * The form field that holds an item's own price.
     */
    public const string FIELD = 'shopPrice';

    /**
     * Enough for a machine in rupiah; more is a typing error.
     */
    private const int MAX_WHOLE_DIGITS = 11;

    public Currency $currency;

    public function __construct(
        private PriceRepositoryInterface $prices,
        private ClockInterface $clock,
        private OfferChangesInterface $offers,
        private ItemFeedsInterface $feeds,
        #[Autowire(param: 'yiggle_hive.currency')]
        string $currency,
    ) {
        $this->currency = Currency::of($currency);
    }

    /**
     * @param list<string> $productIds
     *
     * @return array<string, PriceHistory> by product
     */
    public function histories(array $productIds): array
    {
        return $productIds === [] ? [] : $this->prices->histories($productIds, $this->currency->code);
    }

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, Money> by item, of those that are for sale
     */
    public function of(string $productId, array $itemIds): array
    {
        $history = $this->prices->history($productId, $this->currency->code);
        $prices = [];
        foreach ($itemIds as $itemId) {
            $price = $history->of($itemId, $this->clock->now());
            if ($price !== null) {
                $prices[$itemId] = $price;
            }
        }

        return $prices;
    }

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, Money> what each item has itself, without the product's price
     */
    public function own(string $productId, array $itemIds): array
    {
        $history = $this->prices->history($productId, $this->currency->code);

        return array_filter(array_combine($itemIds, array_map(fn (string $itemId): ?Money => $history->own($itemId, $this->clock->now()), $itemIds)));
    }

    /**
     * One price for the product and all its variants; null takes it out of sale.
     */
    public function changeAll(string $productId, ?int $minor): void
    {
        foreach (array_keys($this->ownOfAll($productId)) as $itemId) {
            if ($itemId !== $productId) {
                $this->change($productId, $itemId, null);
            }
        }
        $this->change($productId, $productId, $minor);
    }

    /**
     * @return array<string, Money> every price the product and its variants have themselves
     */
    public function ownOfAll(string $productId): array
    {
        return $this->own($productId, $this->prices->history($productId, $this->currency->code)->itemIds());
    }

    /**
     * An amount as people type it, `12,50` or `12.50`; null when it is no price. More decimals than the currency has
     * are refused, not rounded.
     */
    public function read(string $entered): ?int
    {
        $digits = $this->currency->fractionDigits;
        $decimals = $digits === 0 ? '' : \sprintf('(?:[.,]\d{1,%d})?', $digits);

        return preg_match(\sprintf('/^\d{1,%d}%s$/D', self::MAX_WHOLE_DIGITS, $decimals), trim($entered)) === 1 ? $this->currency->toMinor($entered) : null;
    }

    /**
     * From now on; the same price as before adds nothing. Null ends the item's own price.
     *
     * @throws CatalogRuleViolation when another system keeps the price
     */
    public function change(string $productId, string $itemId, ?int $minor): void
    {
        if (! $this->isNow($productId, $itemId, $minor)) {
            $this->feeds->guard($itemId, self::FIELD);
            $this->write($productId, $itemId, $minor);
        }
    }

    /**
     * What the system that keeps the price says, also where editors cannot change it.
     *
     * @return bool whether it was different
     */
    public function follow(string $productId, string $itemId, ?int $minor): bool
    {
        if ($this->isNow($productId, $itemId, $minor)) {
            return false;
        }
        $this->write($productId, $itemId, $minor);

        return true;
    }

    private function isNow(string $productId, string $itemId, ?int $minor): bool
    {
        return ($this->own($productId, [$itemId])[$itemId] ?? null)?->minor === $minor;
    }

    private function write(string $productId, string $itemId, ?int $minor): void
    {
        $this->prices->add(new Price($productId, $itemId, $this->currency->code, $minor, $this->clock->now()));
        $this->offers->changed($productId);
    }
}
