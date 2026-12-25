<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Yiggle\Hive\Shop\Domain\FulfilmentState;

/**
 * An order is sent, ready, picked up, or open again. The handler returns nothing.
 *
 * @internal
 */
final readonly class MoveOrderMessage
{
    /**
     * @param bool $tellCustomer whether the customer gets a mail; only for sent and ready
     */
    public function __construct(
        public string $submissionUuid,
        public FulfilmentState $state,
        public ?string $trackingUrl = null,
        public bool $tellCustomer = false,
    ) {
    }
}
