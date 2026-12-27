<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;

/**
 * A shop that picks its orders in a warehouse with places.
 */
final class WarehouseTestKernel extends PickingTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_warehouse';
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-warehouse/src/Warehouse/UserInterface/Controller/Admin/', 'attribute');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $loader->load(\dirname(__DIR__) . '/config/services_test_warehouse.php');
        foreach ([StockInterface::class, ShelfPlacesInterface::class] as $id) {
            $container->setAlias('test.' . $id, $id)->setPublic(true);
        }
        $container->loadFromExtension($this->configurationKey(), [
            'warehouse' => [
                'enabled' => true,
            ],
        ]);
    }
}
