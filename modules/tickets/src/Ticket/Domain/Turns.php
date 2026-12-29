<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * The times a ticket is good for at one part, each with a name of its own: the database keeps one entry per name, whichever door it comes from. Those of
 * today go first, as they are gone tomorrow. The door in the browser counts the same way, and `tests/Fixtures/door-cases.json` holds both to it.
 *
 * @internal
 */
final readonly class Turns
{
    private function __construct(
        private int $daily,
        private int $total,
        private bool $endless,
    ) {
    }

    /**
     * What several kinds give adds up.
     *
     * @param list<array{times: int|null, per: Period}> $rights
     */
    public static function of(array $rights): self
    {
        $sum = static fn (Period $per): int => array_sum(array_map(static fn (array $right): int => $right['per'] === $per ? (int) $right['times'] : 0, $rights));

        return new self($sum(Period::Day), $sum(Period::Total), array_any($rights, static fn (array $right): bool => $right['times'] === null));
    }

    /**
     * @param list<string> $used
     *
     * @return string|null null when there is none left
     */
    public function next(Visit $visit, array $used): ?string
    {
        if ($this->endless) {
            return 'free ' . $visit->id;
        }

        return array_find($this->all($visit->day), static fn (string $turn): bool => ! \in_array($turn, $used, true));
    }

    public function isEndless(): bool
    {
        return $this->endless;
    }

    public function isOne(): bool
    {
        return $this->daily + $this->total === 1;
    }

    /**
     * @return list<string>
     */
    private function all(string $day): array
    {
        return [...self::numbered($day, $this->daily), ...self::numbered('', $this->total)];
    }

    /**
     * @return list<string>
     */
    private static function numbered(string $day, int $times): array
    {
        return $times < 1 ? [] : array_map(static fn (int $turn): string => $day . '#' . $turn, range(1, $times));
    }
}
