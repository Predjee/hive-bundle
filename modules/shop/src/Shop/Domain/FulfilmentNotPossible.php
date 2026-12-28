<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * The message is an `admin` translation key.
 *
 * @internal
 */
final class FulfilmentNotPossible extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    private const string REASON = 'yiggle_hive.shop.orders.error.';

    public static function alreadyMoved(): self
    {
        return new self(self::REASON . 'already_moved');
    }

    public static function orderEnded(): self
    {
        return new self(self::REASON . 'order_ended');
    }

    public static function noLink(): self
    {
        return new self(self::REASON . 'no_link');
    }

    public static function noSender(): self
    {
        return new self(self::REASON . 'no_sender');
    }

    public static function noAddress(): self
    {
        return new self(self::REASON . 'no_address');
    }

    public static function incompleteAddress(): self
    {
        return new self(self::REASON . 'incomplete_address');
    }

    public static function noService(): self
    {
        return new self(self::REASON . 'no_service');
    }

    public static function emptyParcel(): self
    {
        return new self(self::REASON . 'empty_parcel');
    }
}
