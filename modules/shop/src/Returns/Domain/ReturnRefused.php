<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * @internal
 */
final class ReturnRefused extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    private const string REASON = 'yiggle_hive.returns.error.';

    public static function nothingChosen(): self
    {
        return new self(self::REASON . 'nothing_chosen');
    }

    public static function alreadyMoved(): self
    {
        return new self(self::REASON . 'already_moved');
    }

    public static function noAddress(): self
    {
        return new self(self::REASON . 'no_address');
    }

    public static function noLabels(): self
    {
        return new self(self::REASON . 'no_labels');
    }
}
