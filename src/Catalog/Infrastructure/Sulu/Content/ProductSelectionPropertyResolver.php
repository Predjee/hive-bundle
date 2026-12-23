<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Content;

use Sulu\Content\Application\ContentResolver\Value\ContentView;
use Sulu\Content\Application\PropertyResolver\Resolver\PropertyResolverInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * A page property of the type `hive_catalog_product_selection`: the chosen products, in their order.
 *
 * @internal
 */
#[AutoconfigureTag('sulu_content.property_resolver')]
final readonly class ProductSelectionPropertyResolver implements PropertyResolverInterface
{
    #[\Override]
    public function resolve(mixed $data, string $locale, array $params = []): ContentView
    {
        $ids = \is_array($data) && array_is_list($data) ? array_values(array_filter($data, is_string(...))) : [];

        return ContentView::createResolvablesWithReferences(
            ids: $ids,
            resourceLoaderKey: ProductResourceLoader::KEY,
            resourceKey: CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
            view: [],
            priority: 100,
        );
    }

    #[\Override]
    public static function getType(): string
    {
        return CatalogAdminKeys::PRODUCT_SELECTION;
    }
}
