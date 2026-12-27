<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Results;

/**
 * Counts the answers to one question while they are read one by one.
 *
 * @internal
 */
final class QuestionTally
{
    private const int TEXTS = 5;

    private const int MOST_BARS = 12;

    private const int SHOWN_BARS = 10;

    private int $answered = 0;

    /**
     * @var array<array-key, int>
     */
    private array $counts = [];

    /**
     * @var list<string>
     */
    private array $texts = [];

    /**
     * @param bool $keepsTexts what people wrote is shown, not counted
     */
    public function __construct(
        private readonly bool $counted,
        private readonly bool $keepsTexts,
    ) {
    }

    public function add(mixed $answer): void
    {
        $values = array_filter(\is_array($answer) ? $answer : [$answer], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
        if ($values === []) {
            return;
        }
        ++$this->answered;
        foreach (array_filter($values, is_scalar(...)) as $value) {
            $this->keep((string) (\is_bool($value) ? (int) $value : $value));
        }
    }

    public function answered(): int
    {
        return $this->answered;
    }

    /**
     * @return list<string> the newest first
     */
    public function texts(): array
    {
        return $this->texts;
    }

    /**
     * Every option in its own order. Of a long list, such as the countries, only what is chosen most. An option that is no longer offered keeps its value.
     *
     * @param list<array{value: string, label: string}> $options
     *
     * @return list<array{label: string, count: int}>
     */
    public function bars(array $options): array
    {
        $labels = array_column($options, 'label', 'value');
        $bars = [];
        foreach ($labels + array_combine(array_keys($this->counts), array_map(strval(...), array_keys($this->counts))) as $value => $label) {
            $bars[] = [
                'label' => $label,
                'count' => $this->counts[$value] ?? 0,
            ];
        }
        if (\count($options) <= self::MOST_BARS) {
            return $bars;
        }
        usort($bars, static fn (array $one, array $other): int => $other['count'] <=> $one['count']);

        return \array_slice(array_values(array_filter($bars, static fn (array $bar): bool => $bar['count'] > 0)), 0, self::SHOWN_BARS);
    }

    /**
     * @return array{average: float, lowest: float, highest: float}|null
     */
    public function numbers(): ?array
    {
        $counts = array_filter($this->counts, static fn (int|string $value): bool => is_numeric($value), \ARRAY_FILTER_USE_KEY);
        if ($counts === []) {
            return null;
        }
        $values = array_map(floatval(...), array_keys($counts));
        $sum = array_sum(array_map(static fn (float $value, int $count): float => $value * $count, $values, $counts));

        return [
            'average' => round($sum / array_sum($counts), 1),
            'lowest' => min($values),
            'highest' => max($values),
        ];
    }

    /**
     * On a scale from 0 to 10: the share that gives a 9 or 10 minus the share that gives a 6 or less, from -100 to 100.
     */
    public function recommendation(): ?int
    {
        $all = array_sum($this->counts);
        $of = fn (int $from, int $to): int => array_sum(array_intersect_key($this->counts, array_flip(range($from, $to))));

        return $all === 0 ? null : (int) round(100 * ($of(9, 10) - $of(0, 6)) / $all);
    }

    private function keep(string $value): void
    {
        if ($this->counted) {
            $this->counts[$value] = ($this->counts[$value] ?? 0) + 1;
        }
        if ($this->keepsTexts && \count($this->texts) < self::TEXTS) {
            $this->texts[] = $value;
        }
    }
}
