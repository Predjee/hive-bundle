<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shop\Application\Shipping\ParcelNewsInterface;
use Yiggle\Hive\Tests\Support\Shop\TestCarrier;

/**
 * A shop with a shipping service.
 */
final class ShippingTestKernel extends ShopTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_shipping';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(TestCarrier::class)->setAutoconfigured(true)->setPublic(true);
        $container->setAlias('test.parcel_news', ParcelNewsInterface::class)->setPublic(true);
        // Nothing is remembered between two tests.
        $container->loadFromExtension('framework', [
            'cache' => [
                'app' => 'cache.adapter.array',
            ],
        ]);
    }
}
