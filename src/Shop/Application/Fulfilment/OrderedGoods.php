<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\SaleTerms;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * Whether an order holds something the customer still has to get, from a cart or from a choice in any form.
 *
 * @internal
 */
final readonly class OrderedGoods
{
    public function __construct(
        private ProductRepositoryInterface $products,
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
        return array_values(array_filter([...$order->getLines()], fn (OrderLineInterface $line): bool => $line->getItemReference() !== null && $this->isGoods($line->getItemReference())));
    }

    private function isGoods(string $reference): bool
    {
        $itemId = ShopAvailability::itemId(new ItemReference($reference));
        if ($itemId === null) {
            return false;
        }
        $product = $this->products->get($itemId) ?? $this->products->ofVariant($itemId);
        if ($product === null) {
            return false;
        }
        $terms = $this->terms->ofProduct($product->getId());

        return SaleTerms::of($terms[$itemId] ?? null, $terms[$product->getId()] ?? null)->needsShipping();
    }
}
