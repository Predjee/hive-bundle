<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * Which products of an order the customer has, so they can say what they think of them.
 *
 * @internal
 */
final readonly class ReviewableOrders
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private ProductDirectoryInterface $products,
    ) {
    }

    /**
     * @return list<string> product ids; none while it is not paid, sent or collected yet
     */
    public function productsOf(OrderInterface $order): array
    {
        $fulfilment = $this->fulfilments->ofOrder($order->getId());
        $hasIt = $fulfilment === null ? $order->getPaidAt() !== null : \in_array($fulfilment->getState(), [FulfilmentState::Sent, FulfilmentState::PickedUp], true);
        if (! $hasIt) {
            return [];
        }
        $productIds = [];
        foreach ($order->getLines() as $line) {
            $itemId = $line->getItemReference() === null ? null : ShopAvailability::itemId(new ItemReference($line->getItemReference()));
            $productIds[] = $itemId === null ? null : $this->products->productIdOf($itemId);
        }

        return array_values(array_unique(array_filter($productIds)));
    }
}
