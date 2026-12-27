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
    private const int MOST = 20;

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
            trim((string) preg_replace('/[\s\x00-\x1F\x7F]+/u', ' ', $text)) => $units,
        ]);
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
     * For another number of units: the last texts go first, and units that are new have no text yet.
     */
    public function fittedTo(int $total): self
    {
        $units = [];
        foreach ($this->units as $text => $wanted) {
            $units[$text] = min($wanted, $total - array_sum($units));
        }
        $units[''] = ($units[''] ?? 0) + $total - array_sum($units);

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
}
