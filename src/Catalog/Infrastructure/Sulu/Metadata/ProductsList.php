<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * @internal
 */
final readonly class ProductsList implements AdminListInterface
{
    private const string LABEL = 'yiggle_hive.catalog.product.';

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PRODUCTS;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('name', self::LABEL . 'name')->alwaysVisible()->searchable()->notSortable();
        $list->column('sku', self::LABEL . 'sku')->alwaysVisible()->searchable()->notSortable()->shrink();
        $list->column('productType', self::LABEL . 'product_type')->alwaysVisible()->notSortable()->shrink();
        $list->column('variants', self::LABEL . 'variants')->alwaysVisible()->notSortable()->shrink();
        $list->column('enabled', self::LABEL . 'enabled')->alwaysVisible()->notSortable()->type('bool')->shrink();
    }
}
