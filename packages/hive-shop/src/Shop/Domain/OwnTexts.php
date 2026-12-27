<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * What the customer wants on what they order, such as a name to engrave: how many units get which text. Units without a text are under ''.
 *
 * @api
 */
final readonly class OwnTexts
{
    /**
     * Different texts on one line, and the most units that each get a field of their own; above it the texts are only counted.
     */
    public const int MOST = 20;

    /**
     * @param array<array-key, int> $units by text
     */
    public function __construct(
        public array $units = [],
    ) {
    }

    public static function one(string $text, int $units): self
    {
        return new self([
            self::clean($text) => $units,
        ]);
    }

    /**
     * @param list<string> $texts one for each unit
     */
    public static function each(array $texts): self
    {
        return new self(array_count_values(array_map(self::clean(...), $texts)));
    }

    public function and(self $more): self
    {
        $units = $this->units;
        foreach ($more->units as $text => $added) {
            $units[$text] = ($units[$text] ?? 0) + $added;
        }

        return new self($units);
    }

    public function isTooMany(): bool
    {
        return \count($this->units) > self::MOST;
    }

    /**
     * For another number of units: those without a text go first, then the last texts; units that are new have none yet.
     */
    public function fittedTo(int $total): self
    {
        $units = [];
        foreach (array_diff_key($this->units, [
            '' => 0,
        ]) as $text => $wanted) {
            $units[$text] = min($wanted, $total - array_sum($units));
        }
        $units[''] = $total - array_sum($units);

        return new self(array_filter($units));
    }

    /**
     * @param list<int> $numbers one for each text, in their order; of another cart they change nothing
     */
    public function counted(array $numbers): self
    {
        return \count($numbers) === \count($this->units) ? new self(array_filter(array_combine(array_keys($this->units), $numbers))) : $this;
    }

    /**
     * @return list<string> "Emma", "2 × Noah"
     */
    public function lines(): array
    {
        $lines = [];
        foreach ($this->units as $text => $units) {
            if ((string) $text !== '') {
                $lines[] = $units > 1 ? $units . ' × ' . $text : (string) $text;
            }
        }

        return $lines;
    }

    /**
     * @return list<string> one for each unit
     */
    public function perUnit(): array
    {
        return array_merge(...array_map(static fn (int|string $text, int $units): array => array_fill(0, $units, (string) $text), array_keys($this->units), array_values($this->units)));
    }

    /**
     * Of some of the units only, as when a promotion splits them over two lines of the order.
     */
    public function part(int $from, int $units): self
    {
        return self::each(\array_slice($this->perUnit(), $from, $units));
    }

    private static function clean(string $text): string
    {
        return trim((string) preg_replace('/[\s\x00-\x1F\x7F]+/u', ' ', $text));
    }
}
