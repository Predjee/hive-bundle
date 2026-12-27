<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * What of an order is still for sale, to put in the cart in one go.
 *
 * @internal
 */
final readonly class WhatToOrderAgain
{
    public const string ROUTE = 'hive_shop_cart_again';

    public function __construct(
        private ProductDirectoryInterface $products,
        private SellableItems $items,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * Null when nothing of it is for sale any more.
     */
    public function of(OrderInterface $order, string $locale): ?OrderAgain
    {
        $units = self::unitsOf($order);
        $products = array_filter(array_combine(array_keys($units), array_map(fn (int|string $itemId): ?string => $this->products->productIdOf((string) $itemId), array_keys($units))));
        $forSale = array_filter($products === [] ? [] : $this->items->all($products, $locale), static fn (SellableItem $item): bool => ! $item->isSoldOut());
        if ($forSale === []) {
            return null;
        }
        try {
            return new OrderAgain($this->urls->generate(self::ROUTE, [
                '_locale' => $locale,
            ]), array_intersect_key($units, $forSale));
        } catch (RouteNotFoundException) {
            return null;
        }
    }

    /**
     * @return array<string, int> by item id, of what the shop sells
     */
    private static function unitsOf(OrderInterface $order): array
    {
        $units = [];
        foreach ($order->getLines() as $line) {
            $itemId = $line->getItemReference() === null ? null : ShopAvailability::itemId(new ItemReference($line->getItemReference()));
            if ($itemId !== null) {
                $units[$itemId] = ($units[$itemId] ?? 0) + $line->getQuantity();
            }
        }

        return $units;
    }
}
