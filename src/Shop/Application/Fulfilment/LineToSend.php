<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

/**
 * A line of an order of which some units still have to go out.
 *
 * @api
 */
final readonly class LineToSend
{
    /**
     * @param int         $lineId       what `OrderHandlingInterface::sendGoods()` knows it by
     * @param string|null $itemId       the product or variant, null when it is not from the catalogue any more
     * @param string|null $customerText what the customer wants on it
     */
    public function __construct(
        public int $lineId,
        public ?string $itemId,
        public int $units,
        public string $label,
        public ?string $articleNumber = null,
        public ?string $customerText = null,
    ) {
    }
}
