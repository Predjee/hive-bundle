<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * One payment that stayed open or was interrupted.
 *
 * @api
 */
final readonly class FollowPayment implements QueuedMessageInterface
{
    /**
     * @internal sent by the schedule
     */
    public function __construct(
        public string $paymentId,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.payment';
    }
}
