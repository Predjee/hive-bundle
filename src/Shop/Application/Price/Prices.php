<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;

/**
 * What the products cost now, in the shop's currency.
 *
 * @internal
 */
final readonly class Prices
{
    public Currency $currency;

    public function __construct(
        private PriceRepositoryInterface $prices,
        private ClockInterface $clock,
        private MessageBusInterface $bus,
        #[Autowire(param: 'yiggle_hive.shop.currency')]
        string $currency,
    ) {
        $this->currency = Currency::of($currency);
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
     * From now on; the same price as before adds nothing. Null ends the item's own price.
     */
    public function change(string $productId, string $itemId, ?int $minor): void
    {
        $current = $this->own($productId, [$itemId])[$itemId] ?? null;
        if ($current?->minor === $minor) {
            return;
        }
        $this->prices->add(new Price($productId, $itemId, $this->currency->code, $minor, $this->clock->now()));
        // Visitors filter and sort on the price, and a price is no change of the product itself.
        $this->bus->dispatch(new ProductsChanged([$productId]));
    }
}
