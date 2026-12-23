<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * @internal
 */
final readonly class ProductTypesList implements AdminListInterface
{
    private const string LABEL = 'yiggle_hive.catalog.setup.column.';

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('label', self::LABEL . 'label')->alwaysVisible()->searchable()->notSortable();
        $list->column('properties', self::LABEL . 'properties_count')->alwaysVisible()->notSortable()->shrink();
        $list->column('variesIn', self::LABEL . 'varies_in')->alwaysVisible()->notSortable();
    }
}
