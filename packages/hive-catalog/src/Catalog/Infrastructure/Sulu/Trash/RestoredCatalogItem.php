<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Trash;

/**
 * What Sulu opens after a restore.
 *
 * @internal
 */
final readonly class RestoredCatalogItem
{
    public function __construct(
        public string $id,
    ) {
    }
}
