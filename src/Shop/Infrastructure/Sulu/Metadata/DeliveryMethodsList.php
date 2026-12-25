<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * @internal
 */
final readonly class DeliveryMethodsList implements AdminListInterface
{
    #[\Override]
    public static function key(): string
    {
        return ShopAdminKeys::RESOURCE_KEY_DELIVERY;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('name', 'yiggle_hive.shop.delivery.name')->alwaysVisible()->notSortable();
        $list->column('way', 'yiggle_hive.shop.delivery.way.label')->alwaysVisible()->notSortable();
        $list->column('active', 'yiggle_hive.shop.delivery.active')->alwaysVisible()->notSortable()->type('bool');
    }
}
