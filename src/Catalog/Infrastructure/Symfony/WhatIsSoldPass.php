<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Catalog\Application\Bulk\Operation\AddStockOperation;
use Yiggle\Hive\Catalog\Application\Bulk\Operation\SetStockOperation;
use Yiggle\Hive\Catalog\Application\Bulk\Operation\TakeStockOperation;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedPrice;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedShopInterface;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedStockInterface;
use Yiggle\Hive\Catalog\Application\Feed\NothingUnseen;
use Yiggle\Hive\Catalog\Application\Feed\UnseenSalesInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockProxy;

/**
 * A catalogue that only shows products has no prices and no stock. Both come with whatever sells: the bundle's own shop, seen
 * through the ports it fills, or a connected one.
 *
 * @internal
 */
final readonly class WhatIsSoldPass implements CompilerPassInterface
{
    private const string ENTERED = 'yiggle_hive.catalog.count_stock';

    private const string SHOWN = 'yiggle_hive.catalog.show_stock';

    private const string CART = 'yiggle_hive.catalog.has_cart';

    private const string SOLD = 'yiggle_hive.catalog.is_sold';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (! $container->hasAlias(UnseenSalesInterface::class)) {
            return;
        }
        $elsewhere = $container->findTaggedServiceIds(ConnectedShopInterface::class) !== [];
        if (! $elsewhere) {
            self::remove($container, ConnectedPrice::class);
        }

        $here = (string) $container->getAlias(UnseenSalesInterface::class) !== NothingUnseen::class;
        $sold = $elsewhere || $here;
        $container->setParameter(self::CART, $here);
        $container->setParameter(self::SOLD, $sold);
        $entered = $container->getParameter(self::ENTERED) ?? $sold;
        $container->setParameter(self::ENTERED, $entered);
        $container->setParameter(self::SHOWN, $entered === true || $sold || $this->isCountedElsewhere($container));
        if ($entered !== true) {
            self::remove($container, SetStockOperation::class, AddStockOperation::class, TakeStockOperation::class);
        }
    }

    private static function remove(ContainerBuilder $container, string ...$services): void
    {
        array_map($container->removeDefinition(...), array_filter($services, $container->hasDefinition(...)));
    }

    private function isCountedElsewhere(ContainerBuilder $container): bool
    {
        return $container->findTaggedServiceIds(ConnectedStockInterface::class) !== []
            || (string) $container->getAlias(StockInterface::class) !== StockProxy::class;
    }
}
