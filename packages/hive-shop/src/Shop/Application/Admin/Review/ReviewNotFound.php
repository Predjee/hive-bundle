<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Review;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class ReviewNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No review with id "%s".', $id));
    }
}
