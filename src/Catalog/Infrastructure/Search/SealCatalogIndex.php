<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Search;

use CmsIg\Seal\EngineInterface;
use CmsIg\Seal\Reindex\ReindexConfig;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexInterface;

/**
 * Without a SEAL engine there is nothing to keep up to date.
 *
 * @internal
 */
final readonly class SealCatalogIndex implements CatalogIndexInterface
{
    public function __construct(
        private CatalogReindexProvider $provider,
        private ContentLocalesInterface $locales,
        private ?EngineInterface $engine = null,
    ) {
    }

    #[\Override]
    public function index(array $productIds): void
    {
        if ($this->engine === null || $productIds === []) {
            return;
        }
        $identifiers = [];
        foreach ($productIds as $productId) {
            foreach ($this->locales->all() as $locale) {
                $identifiers[] = CatalogIndexFields::id($productId, $locale);
            }
        }
        $this->engine->reindex([$this->provider], ReindexConfig::create()->withIndex(CatalogIndexFields::INDEX)->withIdentifiers($identifiers));
    }
}
