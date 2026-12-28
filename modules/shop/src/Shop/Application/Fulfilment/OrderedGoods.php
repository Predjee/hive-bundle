<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\SaleTerms;
use Yiggle\Hive\Shop\Domain\WithdrawalRight;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * Whether an order holds something the customer still has to get, from a cart or from a choice in any form.
 *
 * @internal
 */
final readonly class OrderedGoods
{
    public function __construct(
        private ProductDirectoryInterface $products,
        private TermsRepositoryInterface $terms,
    ) {
    }

    public function areIn(OrderInterface $order): bool
    {
        return $this->linesOf($order) !== [];
    }

    /**
     * @return list<OrderLineInterface>
     */
    public function linesOf(OrderInterface $order): array
    {
        return $this->linesPerOrder([$order])[$order->getId()] ?? [];
    }

    /**
     * For many orders at once.
     *
     * @param list<OrderInterface> $orders
     *
     * @return array<string, list<OrderLineInterface>> by order
     */
    public function linesPerOrder(array $orders): array
    {
        $lines = array_map(static fn (OrderInterface $order): array => [...$order->getLines()], array_column(array_map(static fn (OrderInterface $order): array => [$order->getId(), $order], $orders), 1, 0));
        $itemIds = array_values(array_unique(array_filter(array_map(self::itemOf(...), array_merge(...array_values($lines))))));
        $productIds = $this->products->productIdsOf($itemIds);
        $terms = $this->terms->ofProducts(array_values(array_unique($productIds)));
        $isSent = static function (OrderLineInterface $line) use ($productIds, $terms): bool {
            $itemId = self::itemOf($line);
            $productId = $productIds[$itemId ?? ''] ?? null;
            if ($productId === null) {
                // Removed since it was ordered: the customer still has to get it.
                return $itemId !== null;
            }

            return SaleTerms::of($terms[$itemId] ?? null, $terms[$productId] ?? null)->needsShipping();
        };

        return array_map(static fn (array $ofOrder): array => array_values(array_filter($ofOrder, $isSent)), $lines);
    }

    private static function itemOf(OrderLineInterface $line): ?string
    {
        return $line->getItemReference() === null ? null : ShopAvailability::itemId(new ItemReference($line->getItemReference()));
    }

    /**
     * Whether it holds anything the shop sells, also a service.
     */
    public function hasItems(OrderInterface $order): bool
    {
        return array_any($order->getLines(), static fn (OrderLineInterface $line): bool => $line->getItemReference() !== null && ShopAvailability::itemId(new ItemReference($line->getItemReference())) !== null);
    }

    /**
     * @return list<string> the names of what a consumer cannot withdraw from
     */
    public function excludedFromWithdrawal(OrderInterface $order): array
    {
        $names = [];
        foreach ($order->getLines() as $line) {
            if ($this->isExcludedFromWithdrawal($line)) {
                $names[] = $line->getLabel();
            }
        }

        return array_values(array_unique($names));
    }

    public function isExcludedFromWithdrawal(OrderLineInterface $line): bool
    {
        return $this->termsOf($line)?->withdrawal === WithdrawalRight::Excluded;
    }

    private function termsOf(OrderLineInterface $line): ?SaleTerms
    {
        $itemId = self::itemOf($line);
        $productId = $itemId === null ? null : $this->products->productIdOf($itemId);
        if ($productId === null) {
            return null;
        }
        $terms = $this->terms->ofProduct($productId);

        return SaleTerms::of($terms[$itemId] ?? null, $terms[$productId] ?? null);
    }
}
