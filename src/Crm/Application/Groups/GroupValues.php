<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * Reads what a form sent for a condition.
 *
 * @internal
 */
final class GroupValues
{
    private const int MOST_MONTHS = 600;

    private function __construct()
    {
    }

    /**
     * @return list<string>
     */
    public static function ids(mixed $value): array
    {
        return \is_array($value) ? array_values(array_map(strval(...), array_filter($value, static fn (mixed $id): bool => (\is_string($id) || \is_int($id)) && $id !== ''))) : [];
    }

    /**
     * That many months ago, null when none were filled in.
     */
    public static function since(mixed $months, ClockInterface $clock): ?\DateTimeImmutable
    {
        $months = min(self::MOST_MONTHS, WholeNumber::of($months) ?? 0);

        return $months < 1 ? null : $clock->now()->modify(\sprintf('-%d months', $months));
    }
}
