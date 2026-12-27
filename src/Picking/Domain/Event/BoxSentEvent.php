<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain\Event;

/**
 * A box is packed and goes out, of whatever shop its order is. An order of our own shop also gives a `GoodsMovedEvent`.
 *
 * @api
 */
final readonly class BoxSentEvent
{
    /**
     * @param string             $orderId with its source, such as `woocommerce:1005`
     * @param array<string, int> $units   by item of our catalogue; what it does not have is left out
     */
    public function __construct(
        public string $orderId,
        public string $reference,
        public array $units,
    ) {
    }
}
