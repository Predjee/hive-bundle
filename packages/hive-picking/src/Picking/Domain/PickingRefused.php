<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * The message is an `admin` translation key.
 *
 * @internal
 */
final class PickingRefused extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    private const string REASON = 'yiggle_hive.picking.error.';

    public static function nothingToPick(): self
    {
        return new self(self::REASON . 'nothing_to_pick');
    }

    public static function taken(): self
    {
        return new self(self::REASON . 'taken');
    }

    public static function notInRound(): self
    {
        return new self(self::REASON . 'not_in_round');
    }

    public static function notPicked(): self
    {
        return new self(self::REASON . 'not_picked');
    }

    public static function emptyBox(): self
    {
        return new self(self::REASON . 'empty_box');
    }

    public static function notComplete(): self
    {
        return new self(self::REASON . 'not_complete');
    }

    /**
     * @param string $reason a sentence, or an `admin` translation key
     */
    public static function because(string $reason, ?\Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
