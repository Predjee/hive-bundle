<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * The stock of a sellable item changed: `itemId` is the product without variants or the variant. `onHand` is null when
 * it is no longer counted, `previous` when it was not counted before. Dispatched synchronously, in the transaction that
 * changes it.
 *
 * @api
 */
final readonly class StockChangedEvent
{
    public function __construct(
        public string $productId,
        public string $itemId,
        public ?int $onHand,
        public ?int $previous,
    ) {
    }
}
