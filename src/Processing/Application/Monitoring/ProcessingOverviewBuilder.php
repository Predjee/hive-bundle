<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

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
     * @param iterable<ThroughputInterface>               $throughput
     */
    public function __construct(
        private ProcessingSnapshots $snapshots,
        private ProcessingHealth $health,
        #[AutowireIterator(ProcessingSignalProviderInterface::class)]
        private iterable $signalProviders = [],
        #[AutowireIterator(ThroughputInterface::class)]
        private iterable $throughput = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(\DateTimeImmutable $now): array
    {
        $signals = $this->health->evaluate($this->snapshots->at($now));
        foreach ($this->signalProviders as $provider) {
            array_push($signals, ...$provider->signals($now));
        }

        return [
            'status' => $this->health->overall($signals)->value,
            'checkedAt' => $now->format(\DATE_ATOM),
            'signals' => array_map(self::signalOf(...), $signals),
            'throughput' => $this->throughput($now),
        ];
    }

    /**
     * @return list<array{key: string, day: int, week: int}>
     */
    private function throughput(\DateTimeImmutable $now): array
    {
        $rows = [];
        foreach ($this->throughput as $source) {
            $day = $source->since($now->modify('-1 day'));
            foreach ($source->since($now->modify('-7 days')) as $key => $week) {
                $rows[] = [
                    'key' => $key,
                    'day' => $day[$key] ?? 0,
                    'week' => $week,
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private static function signalOf(Signal $signal): array
    {
        return [
            'key' => $signal->key,
            'status' => $signal->status->value,
            'count' => $signal->count,
            'at' => $signal->at?->format(\DATE_ATOM),
            'details' => $signal->details,
            'hint' => (object) $signal->hint,
        ];
    }
}
