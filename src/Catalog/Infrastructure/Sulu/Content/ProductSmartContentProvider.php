<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Content;

use Sulu\Bundle\AdminBundle\SmartContent\Configuration\Builder;
use Sulu\Bundle\AdminBundle\SmartContent\Configuration\ProviderConfigurationInterface;
use Sulu\Bundle\AdminBundle\SmartContent\SmartContentProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * *Products* in smart content: from a category, with or without its subcategories, of chosen product types; only
 * products shown in the page's language.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_content.smart_content_provider', [
    'type' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
])]
final readonly class ProductSmartContentProvider implements SmartContentProviderInterface
{
    public function __construct(
        private ShownProductsQueryInterface $products,
        private ProductTypeRepositoryInterface $productTypes,
    ) {
    }

    #[\Override]
    public function getConfiguration(): ProviderConfigurationInterface
    {
        return Builder::create()
            ->enableDatasource(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, 'tree_table')
            ->enableTypes(array_map(static fn (ProductType $type): array => [
                'type' => $type->getId(),
                'title' => $type->getLabels()->first(),
            ], $this->productTypes->all()))
            ->enableLimit()
            ->enablePagination()
            ->enablePresentAs()
            ->getConfiguration();
    }

    #[\Override]
    public function countBy(array $filters, array $params = []): int
    {
        return $this->products->count($filters['locale'], $filters['dataSource'], $filters['includeSubFolders'], array_values($filters['types']));
    }

    #[\Override]
    public function findFlatBy(array $filters, array $sortBys, array $params = []): array
    {
        return array_map(static fn (array $row): array => [
            'id' => $row['id'],
            'title' => $row['name'],
        ], $this->products->find($filters['locale'], $filters['dataSource'], $filters['includeSubFolders'], array_values($filters['types']), $filters['limit'], $filters['offset']));
    }

    #[\Override]
    public function getType(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PRODUCTS;
    }

    #[\Override]
    public function getResourceLoaderKey(): string
    {
        return ProductResourceLoader::KEY;
    }
}
