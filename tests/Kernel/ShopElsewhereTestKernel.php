<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Tests\Support\Bridge\OutsidePrice;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShop;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShopApi;
use Yiggle\Hive\Tests\Support\Bridge\OutsideStock;

/**
 * The catalogue with another shop: the bundle's own is off.
 */
final class ShopElsewhereTestKernel extends CatalogTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_shop_elsewhere';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension($this->configurationKey(), [
            'catalog' => [
                'count_stock' => false,
            ],
        ]);
        $container->register(OutsideShopApi::class)->setPublic(true);
        $container->autowire(OutsideShop::class)->setAutoconfigured(true);
        $container->autowire(OutsidePrice::class)->setAutoconfigured(true);
        $container->autowire(OutsideStock::class);
        $container->setAlias(StockInterface::class, OutsideStock::class)->setPublic(true);
    }
}
