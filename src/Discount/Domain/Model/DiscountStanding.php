<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Domain\Model;

/**
 * Where a code or series stands at a moment: switched off, ended (past its last day or without a use left), not
 * started yet, or usable.
 *
 * @internal
 */
enum DiscountStanding: string
{
    case Usable = 'usable';
    case Scheduled = 'scheduled';
    case Ended = 'ended';
    case Off = 'off';

    public static function of(bool $switchedOn, ?\DateTimeImmutable $validFrom, ?\DateTimeImmutable $validUntil, bool $usesLeft, \DateTimeImmutable $now): self
    {
        return match (true) {
            ! $switchedOn => self::Off,
            ! $usesLeft, $validUntil !== null && $validUntil < $now => self::Ended,
            $validFrom !== null && $validFrom > $now => self::Scheduled,
            default => self::Usable,
        };
    }
}
