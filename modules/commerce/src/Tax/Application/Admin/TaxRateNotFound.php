<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Admin;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class TaxRateNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function withId(int $id): self
    {
        return new self(\sprintf('No VAT rate entry with id %d.', $id));
    }
}
