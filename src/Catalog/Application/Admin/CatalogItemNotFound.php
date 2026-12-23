<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * @internal
 */
final class CatalogItemNotFound extends \RuntimeException
{
    public static function of(string $kind, string $id): self
    {
        return new self(\sprintf('No %s with id "%s".', $kind, $id));
    }
}
