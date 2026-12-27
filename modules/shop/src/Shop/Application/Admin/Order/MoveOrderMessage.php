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
     * @param array<int, int>|null $units what goes in this parcel, by the id of the order line; null for everything
     * @param bool $restFollows whether what is left goes out later
     */
    public function __construct(
        public string $submissionUuid,
        public FulfilmentState $state,
        public ?string $trackingUrl = null,
        public bool $tellCustomer = false,
        public ?array $units = null,
        public bool $restFollows = true,
    ) {
    }
}
