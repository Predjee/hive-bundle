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

    /**
     * @param array<string, string>       $labels by key
     * @param array<string, list<string>> $needs  keys by key
     * @param list<string>                $ticked
     * @param list<string>                $fixed  stay ticked
     */
    public function __construct(
        public readonly array $labels,
        private readonly array $needs,
        private array $ticked,
        private readonly array $fixed = [],
    ) {
        array_walk($ticked, $this->tick(...));
        array_walk($fixed, $this->tick(...));
    }

    public function move(int $lines): void
    {
        $this->at = ($this->at + $lines + \count($this->labels)) % \count($this->labels);
    }

    public function toggle(): void
    {
        $key = array_keys($this->labels)[$this->at];
        $this->has($key) ? $this->untick($key) : $this->tick($key);
    }

    public function isAt(string $key): bool
    {
        return array_keys($this->labels)[$this->at] === $key;
    }

    public function has(string $key): bool
    {
        return \in_array($key, $this->ticked, true);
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
