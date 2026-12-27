<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Yiggle\Hive\Shop\Application\Shipping\ShippingCheck;

/**
 * A shop with a warehouse.
 */
class PickingTestKernel extends ShopTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_picking';
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-picking/src/Picking/UserInterface/Controller/Admin/', 'attribute');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $loader->load(\dirname(__DIR__) . '/config/services_test_picking.php');
        $container->setAlias('test.shipping_check', ShippingCheck::class)->setPublic(true);
        $container->loadFromExtension($this->configurationKey(), [
            'picking' => [
                'enabled' => true,
            ],
            'shop' => [
                'practice_carrier' => true,
            ],
        ]);
    }
}
