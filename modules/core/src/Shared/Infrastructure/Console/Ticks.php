<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

/**
 * A list to tick: ticking a line ticks what it needs, unticking one unticks what cannot do without it.
 *
 * @internal
 */
final class Ticks
{
    private int $at = 0;

    public private(set) bool $isOne = false;

    /**
     * @param array<string, string>       $labels by key
     * @param array<string, list<string>> $needs  keys by key
     * @param list<string>                $ticked
     * @param list<string>                $fixed  stay ticked
     * @param array<string, string>       $hints  what a line gives, by key
     */
    public function __construct(
        public readonly array $labels,
        private readonly array $needs,
        private array $ticked,
        private readonly array $fixed = [],
        public readonly array $hints = [],
    ) {
        array_walk($ticked, $this->tick(...));
        array_walk($fixed, $this->tick(...));
    }

    /**
     * To choose one of: the line somebody stands on.
     *
     * @param array<string, string> $labels by key
     */
    public static function one(array $labels, string $chosen): self
    {
        $ticks = new self($labels, [], []);
        $ticks->isOne = true;
        $ticks->at = (int) array_search($chosen, array_keys($labels), true);

        return $ticks;
    }

    public function move(int $lines): void
    {
        $this->at = ($this->at + $lines + \count($this->labels)) % \count($this->labels);
    }

    public function toggle(): void
    {
        $key = array_keys($this->labels)[$this->at];
        if (! $this->isOne) {
            $this->has($key) ? $this->untick($key) : $this->tick($key);
        }
    }

    public function isAt(string $key): bool
    {
        return array_keys($this->labels)[$this->at] === $key;
    }

    public function has(string $key): bool
    {
        return $this->isOne ? $this->isAt($key) : \in_array($key, $this->ticked, true);
    }

    public function isFixed(string $key): bool
    {
        return \in_array($key, $this->fixed, true);
    }

    /**
     * @return list<string> in the order of the list
     */
    public function keys(): array
    {
        return array_values(array_filter(array_keys($this->labels), $this->has(...)));
    }

    private function tick(string $key): void
    {
        if (! $this->has($key)) {
            $this->ticked[] = $key;
        }
        array_map($this->tick(...), $this->needs[$key] ?? []);
    }

    private function untick(string $key): void
    {
        if ($this->isFixed($key)) {
            return;
        }
        $this->ticked = array_values(array_diff($this->ticked, [$key]));
        foreach ($this->needs as $other => $needed) {
            if (\in_array($key, $needed, true) && $this->has($other)) {
                $this->untick($other);
            }
        }
    }
}
