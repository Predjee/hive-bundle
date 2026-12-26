<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class CatalogItemNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $kind, string $id): self
    {
        return new self(\sprintf('No %s with id "%s".', $kind, $id));
    }
}
