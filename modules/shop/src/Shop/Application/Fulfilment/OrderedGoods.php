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
        return array_values(array_filter([...$order->getLines()], fn (OrderLineInterface $line): bool => $this->termsOf($line)?->needsShipping() === true));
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
        $itemId = $line->getItemReference() === null ? null : ShopAvailability::itemId(new ItemReference($line->getItemReference()));
        $productId = $itemId === null ? null : $this->products->productIdOf($itemId);
        if ($productId === null) {
            return null;
        }
        $terms = $this->terms->ofProduct($productId);

        return SaleTerms::of($terms[$itemId] ?? null, $terms[$productId] ?? null);
    }
}
