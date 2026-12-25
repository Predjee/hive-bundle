<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShop;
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
        $container->register(OutsideShop::class)->setPublic(true)->setAutoconfigured(true);
        $container->register(OutsideStock::class)->setPublic(true)->setAutoconfigured(true);
    }
}
