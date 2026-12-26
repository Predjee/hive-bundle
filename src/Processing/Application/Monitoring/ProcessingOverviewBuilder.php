<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Labels are translated by the admin, so this returns keys and numbers only.
 *
 * @internal
 */
final readonly class ProcessingOverviewBuilder
{
    /**
     * @param iterable<ProcessingSignalProviderInterface> $signalProviders
     */
    public function __construct(
        private ProcessingSnapshots $snapshots,
        private ProcessingThroughput $throughput,
        private ProcessingHealth $health,
        #[Autowire(param: 'yiggle_hive.processing.queue_transport')]
        private string $queueTransport,
        #[Autowire(param: 'yiggle_hive.processing.failure_transport')]
        private string $failureTransport,
        #[AutowireIterator(ProcessingSignalProviderInterface::class)]
        private iterable $signalProviders = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(\DateTimeImmutable $now): array
    {
        $signals = $this->health->evaluate($this->snapshots->at($now));
        $thresholds = [
            'workerMinutes' => intdiv(ProcessingHealth::WORKER_STALE_AFTER_SECONDS, 60),
            'unconfirmedMinutes' => ProcessingHealth::UNCONFIRMED_AFTER_MINUTES,
        ];
        foreach ($this->signalProviders as $provider) {
            array_push($signals, ...$provider->signals($now));
            $thresholds = [...$thresholds, ...$provider->thresholds()];
        }

        return [
            'status' => $this->health->overall($signals)->value,
            'checkedAt' => $now->format(\DATE_ATOM),
            'transports' => [
                'queue' => $this->queueTransport,
                'failure' => $this->failureTransport,
            ],
            'thresholds' => $thresholds,
            'signals' => array_map(self::signalOf(...), $signals),
            'throughput' => [
                $this->throughput->since('day', $now->modify('-1 day')),
                $this->throughput->since('week', $now->modify('-7 days')),
            ],
        ];
    }

    /**
     * @return array{key: string, status: string, count: int|null, at: string|null, details: list<string>}
     */
    private static function signalOf(Signal $signal): array
    {
        return [
            'key' => $signal->key,
            'status' => $signal->status->value,
            'count' => $signal->count,
            'at' => $signal->at?->format(\DATE_ATOM),
            'details' => $signal->details,
        ];
    }
}
