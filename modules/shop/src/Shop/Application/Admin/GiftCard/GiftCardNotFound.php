<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\GiftCard;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class GiftCardNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No gift card with id "%s".', $id));
    }
}
