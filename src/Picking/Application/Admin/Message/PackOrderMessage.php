<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Admin\Message;

/**
 * What is in the box goes to the customer; what was not there waits for the next round.
 *
 * @internal
 */
final readonly class PackOrderMessage
{
    public function __construct(
        public string $roundId,
        public string $orderId,
        public ?string $trackingUrl,
        public bool $tellCustomer,
    ) {
    }
}
