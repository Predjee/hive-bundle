<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * @internal
 */
final readonly class PropertiesList implements AdminListInterface
{
    private const string LABEL = 'yiggle_hive.catalog.setup.column.';

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PROPERTIES;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('label', self::LABEL . 'label')->alwaysVisible()->searchable()->notSortable();
        $list->column('kind', self::LABEL . 'kind')->alwaysVisible()->notSortable()->shrink();
        $list->column('tab', self::LABEL . 'tab')->alwaysVisible()->notSortable()->shrink();
        $list->column('translatable', self::LABEL . 'translatable')->alwaysVisible()->notSortable()->type('bool')->shrink();
        $list->column('filterable', self::LABEL . 'filterable')->alwaysVisible()->notSortable()->type('bool')->shrink();
    }
}
