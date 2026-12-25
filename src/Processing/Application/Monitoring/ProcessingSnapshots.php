<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Yiggle\Hive\Notification\Application\Mail\Confirmation\ConfirmationDelivery;
use Yiggle\Hive\Processing\Application\Query\ProcessingQueryInterface;
use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Processing\Application\Queue\WorkerHeartbeatInterface;

/**
 * What the queue, the worker and the confirmation mails look like at one moment.
 *
 * @internal
 */
final readonly class ProcessingSnapshots
{
    public function __construct(
        private MessageQueueInterface $queue,
        private WorkerHeartbeatInterface $heartbeat,
        private ProcessingQueryInterface $submissions,
    ) {
    }

    public function at(\DateTimeImmutable $now): ProcessingSnapshot
    {
        return new ProcessingSnapshot(
            $now,
            $this->queue->queuedCount(),
            $this->queue->failedCount(),
            $this->heartbeat->lastSeen(),
            $this->submissions->countUnconfirmed(ConfirmationDelivery::TYPES, self::unconfirmedBefore($now)),
        );
    }

    public static function unconfirmedBefore(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return $now->modify(\sprintf('-%d minutes', ProcessingHealth::UNCONFIRMED_AFTER_MINUTES));
    }
}
