<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class PromotionNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No promotion with id "%s".', $id));
    }
}
