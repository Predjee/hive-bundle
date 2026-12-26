<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * Every whole number from one to another, such as the years a car was made; an end that is open is null.
 *
 * @internal
 */
final readonly class NumberSpan
{
    /**
     * More is no list a visitor picks from.
     */
    private const int MOST = 500;

    public function __construct(
        public ?int $from,
        public ?int $to,
    ) {
    }

    /**
     * The numbers at least one of them holds. An open end runs to the lowest or highest number allowed, else to the one known.
     *
     * @param list<self> $spans
     *
     * @return list<string> in order, none when there are too many
     */
    public static function numbers(array $spans, self $allowed): array
    {
        $known = array_filter(array_merge(array_column($spans, 'from'), array_column($spans, 'to')), static fn (?int $end): bool => $end !== null);
        if ($known === []) {
            return [];
        }
        $lowest = $allowed->from ?? min($known);
        $highest = $allowed->to ?? max($known);
        $numbers = [];
        foreach ($spans as $span) {
            $from = $span->from ?? $lowest;
            $to = $span->to ?? $highest;
            if ($to - $from >= self::MOST) {
                return [];
            }
            $numbers += array_fill_keys($from > $to ? [] : range($from, $to), true);
        }
        ksort($numbers);

        return \count($numbers) > self::MOST ? [] : array_map(strval(...), array_keys($numbers));
    }
}
