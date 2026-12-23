<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Sulu\Bundle\HttpCacheBundle\ReferenceStore\ReferenceStoreInterface;

/**
 * Tags a cached page with what it shows, so saving that product or category clears it.
 *
 * @internal
 */
final readonly class CacheReferences
{
    public function __construct(
        private ?ReferenceStoreInterface $store = null,
    ) {
    }

    public function add(string $resourceKey, string $id): void
    {
        $this->store?->add($id, $resourceKey);
    }
}
