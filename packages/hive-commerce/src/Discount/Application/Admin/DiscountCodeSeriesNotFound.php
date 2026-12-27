<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class DiscountCodeSeriesNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function withUuid(string $uuid): self
    {
        return new self(\sprintf('Discount code series "%s" not found.', $uuid));
    }
}
