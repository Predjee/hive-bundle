<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Ordering\Application\Refund\RefundedUnitsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * The gift cards an order holds: one for every unit, worth what one costs before a discount.
 *
 * @internal
 */
final readonly class GiftCardLines
{
    public function __construct(
        private ProductDirectoryInterface $products,
        private TermsRepositoryInterface $terms,
        private RefundedUnitsInterface $refunded,
    ) {
    }

    /**
     * @return list<Money>
     */
    public function of(OrderInterface $order): array
    {
        return $this->amounts($order, static fn (OrderLineInterface $line): int => $line->getQuantity());
    }

    /**
     * @return list<Money> of those the money went back for
     */
    public function refundedOf(OrderInterface $order): array
    {
        $refunded = $this->refunded->of($order);

        return $this->amounts($order, static fn (OrderLineInterface $line): int => min($line->getQuantity(), $refunded[(int) $line->getId()] ?? 0));
    }

    /**
     * @param \Closure(OrderLineInterface): int $units
     *
     * @return list<Money>
     */
    private function amounts(OrderInterface $order, \Closure $units): array
    {
        $amounts = [];
        foreach ($order->getLines() as $line) {
            if ($line->getQuantity() > 0 && $line->getGross()->minor > 0 && $this->isGiftCard($line)) {
                $amounts = [...$amounts, ...array_fill(0, $units($line), new Money(intdiv($line->getGross()->minor, $line->getQuantity()), $line->getGross()->currency))];
            }
        }

        return $amounts;
    }

    private function isGiftCard(OrderLineInterface $line): bool
    {
        $itemId = $line->getItemReference() === null ? null : ShopAvailability::itemId(new ItemReference($line->getItemReference()));
        $productId = $itemId === null ? null : $this->products->productIdOf($itemId);
        if ($productId === null) {
            return false;
        }
        $terms = $this->terms->ofProduct($productId);

        return ($terms[$itemId] ?? null)?->isGiftCard() === true || ($terms[$productId] ?? null)?->isGiftCard() === true;
    }
}
