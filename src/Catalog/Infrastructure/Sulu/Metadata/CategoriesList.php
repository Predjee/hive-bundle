<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * @internal
 */
final readonly class CategoriesList implements AdminListInterface
{
    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_CATEGORIES;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('name', 'yiggle_hive.catalog.category.name')->alwaysVisible()->notSortable();
    }
}
