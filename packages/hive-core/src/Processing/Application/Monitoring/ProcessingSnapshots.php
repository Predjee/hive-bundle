<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Processing\Application\Queue\WorkerHeartbeatInterface;

/**
 * What the queue and the worker look like at one moment.
 *
 * @internal
 */
final readonly class ProcessingSnapshots
{
    public function __construct(
        private MessageQueueInterface $queue,
        private WorkerHeartbeatInterface $heartbeat,
    ) {
    }

    public function at(\DateTimeImmutable $now): ProcessingSnapshot
    {
        return new ProcessingSnapshot($now, $this->queue->queuedCount(), $this->queue->failedCount(), $this->heartbeat->lastSeen());
    }
}
