<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The thresholds assume a consumer that runs at least every few minutes.
 *
 * @internal
 */
final readonly class ProcessingHealth
{
    public const string QUEUE = 'queue';

    public const string WORKER = 'worker';

    public const string FAILED = 'failed';

    public const int WORKER_STALE_AFTER_SECONDS = 300;

    public function __construct(
        #[Autowire(param: 'yiggle_hive.processing.queue_transport')]
        private string $queueTransport = 'async',
        #[Autowire(param: 'yiggle_hive.processing.failure_transport')]
        private string $failureTransport = 'failed',
    ) {
    }

    /**
     * @return list<Signal>
     */
    public function evaluate(ProcessingSnapshot $snapshot): array
    {
        $workerStale = $this->isWorkerStale($snapshot);

        return [
            new Signal(self::QUEUE, $this->queueStatus($snapshot->queued, $workerStale), $snapshot->queued, hint: [
                'transport' => $this->queueTransport,
            ]),
            new Signal(self::WORKER, $this->workerStatus($snapshot, $workerStale), null, $snapshot->workerSeenAt, hint: [
                'minutes' => intdiv(self::WORKER_STALE_AFTER_SECONDS, 60),
            ]),
            Signal::counting(self::FAILED, $snapshot->failed, SignalStatus::Error, [
                'transport' => $this->failureTransport,
            ]),
        ];
    }

    /**
     * @param list<Signal> $signals
     */
    public function overall(array $signals): SignalStatus
    {
        $worst = SignalStatus::Ok;
        foreach ($signals as $signal) {
            if ($signal->status->severity() > $worst->severity()) {
                $worst = $signal->status;
            }
        }

        return $worst;
    }

    /**
     * Work is waiting and nobody does it.
     */
    public function isStopped(ProcessingSnapshot $snapshot): bool
    {
        return $this->queueStatus($snapshot->queued, $this->isWorkerStale($snapshot)) === SignalStatus::Error;
    }

    private function isWorkerStale(ProcessingSnapshot $snapshot): bool
    {
        return $snapshot->workerSeenAt === null
            || $snapshot->now->getTimestamp() - $snapshot->workerSeenAt->getTimestamp() > self::WORKER_STALE_AFTER_SECONDS;
    }

    private function queueStatus(?int $queued, bool $workerStale): SignalStatus
    {
        return match (true) {
            $queued === null => SignalStatus::Unknown,
            $queued > 0 && $workerStale => SignalStatus::Error,
            default => SignalStatus::Ok,
        };
    }

    // A heartbeat is lost on every cache clear (e.g. a deploy), so a missing one only alarms when work is waiting.
    private function workerStatus(ProcessingSnapshot $snapshot, bool $workerStale): SignalStatus
    {
        return match (true) {
            ! $workerStale => SignalStatus::Ok,
            ($snapshot->queued ?? 0) > 0 => SignalStatus::Error,
            $snapshot->workerSeenAt === null => SignalStatus::Unknown,
            default => SignalStatus::Warning,
        };
    }
}
