<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Search;

use CmsIg\Seal\Reindex\ReindexConfig;
use CmsIg\Seal\Reindex\StaticReindexProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Application\Search\ProductDocuments;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Every product in every content locale; with identifiers only those, and SEAL removes the ones of removed products.
 *
 * @internal
 */
#[AutoconfigureTag('cmsig_seal.reindex_provider')]
final readonly class CatalogReindexProvider implements StaticReindexProviderInterface
{
    private const int BATCH = 50;

    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductDocuments $documents,
        private ContentLocalesInterface $locales,
    ) {
    }

    #[\Override]
    public function total(): ?int
    {
        return null;
    }

    #[\Override]
    public function provide(ReindexConfig $reindexConfig): \Generator
    {
        $identifiers = $reindexConfig->getIdentifiers();
        $productIds = $identifiers === []
            ? $this->products->ids()
            : array_values(array_unique(array_map(static fn (string $identifier): string => explode(':', $identifier, 2)[0], $identifiers)));
        foreach (array_chunk($productIds, self::BATCH) as $batch) {
            yield from $this->batch($batch);
            // Only a full reindex, from the console, lets go of the products; a request keeps using them.
            if ($identifiers === []) {
                $this->products->forget();
            }
        }
    }

    #[\Override]
    public function getIndexName(): string
    {
        return CatalogIndexFields::INDEX;
    }

    /**
     * @param list<string> $productIds
     *
     * @return \Generator<array<string, mixed>>
     */
    private function batch(array $productIds): \Generator
    {
        foreach ($productIds as $id) {
            $product = $this->products->get($id);
            yield from $product instanceof Product ? $this->documentsOf($product) : [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documentsOf(Product $product): array
    {
        return array_map(fn (string $locale): array => $this->documents->of($product, $locale), $this->locales->all());
    }
}
