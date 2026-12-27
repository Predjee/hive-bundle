<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Infrastructure\Check;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingHealth;
use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Processing\Application\Queue\WorkerHeartbeatInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * Something works the queue.
 *
 * @internal
 */
final readonly class MessengerConsumerCheck implements SetupCheckInterface
{
    public function __construct(
        private MessageQueueInterface $queue,
        private WorkerHeartbeatInterface $heartbeat,
        #[Autowire(param: 'yiggle_hive.processing.queue_transport')]
        private string $queueTransport,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[\Override]
    public function check(): array
    {
        return [$this->result()];
    }

    private function result(): CheckResult
    {
        $label = 'Messenger consumer';
        $fix = \sprintf('Run bin/console messenger:consume %s from a cron job or a process manager.', $this->queueTransport);
        $lastSeen = $this->heartbeat->lastSeen();
        $queued = $this->queue->queuedCount();
        $stale = $lastSeen === null
            || $this->clock->now()->getTimestamp() - $lastSeen->getTimestamp() > ProcessingHealth::WORKER_STALE_AFTER_SECONDS;

        if (! $stale) {
            return CheckResult::ok($label, \sprintf('Last seen %s.', $lastSeen->format(\DATE_ATOM)));
        }

        if (($queued ?? 0) > 0) {
            return CheckResult::error($label, \sprintf('%d message(s) waiting and no consumer seen recently. %s', $queued, $fix));
        }

        // The heartbeat lives in the cache, so a deploy or cache clear forgets it.
        return CheckResult::warning($label, ($lastSeen === null ? 'No consumer seen since the last cache clear. ' : \sprintf('No consumer seen since %s. ', $lastSeen->format(\DATE_ATOM))) . $fix);
    }
}
