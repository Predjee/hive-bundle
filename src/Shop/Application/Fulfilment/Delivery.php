<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Shop\Domain\FulfilmentState;

/**
 * How far an order is on its way to the customer.
 *
 * @api
 */
final readonly class Delivery
{
    /**
     * @param list<SentParcel> $parcels that went out, the first one first
     */
    public function __construct(
        public FulfilmentState $state,
        public ?string $trackingUrl = null,
        public array $parcels = [],
    ) {
    }
}
