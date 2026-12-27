<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Admin\Message;

/**
 * An order goes back to those that wait, or out of the round when it is cancelled.
 *
 * @internal
 */
final readonly class LeaveOrderMessage
{
    public function __construct(
        public string $roundId,
        public string $orderId,
    ) {
    }
}
