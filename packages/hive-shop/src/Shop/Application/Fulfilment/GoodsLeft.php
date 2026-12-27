<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * A line of an order of which some units still have to go out.
 *
 * @internal
 */
final readonly class GoodsLeft
{
    public function __construct(
        public OrderLineInterface $line,
        public int $units,
    ) {
    }

    public function id(): int
    {
        return (int) $this->line->getId();
    }

    /**
     * The product or variant; null when the shop does not know it.
     */
    public function itemId(): ?string
    {
        $reference = $this->line->getItemReference();

        return $reference === null ? null : ShopAvailability::itemId(new ItemReference($reference));
    }

    public function text(): string
    {
        return $this->units > 1 ? $this->units . ' × ' . $this->line->getLabel() : $this->line->getLabel();
    }
}
