<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;
use Yiggle\Hive\Warehouse\Application\Goods\NobodySells;
use Yiggle\Hive\Warehouse\Application\Goods\WaitingUnitsInterface;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;
use Yiggle\Hive\Warehouse\Domain\Repository\PlaceRepositoryInterface;
use Yiggle\Hive\Warehouse\Infrastructure\Doctrine\DoctrineGoodsRepository;
use Yiggle\Hive\Warehouse\Infrastructure\Doctrine\DoctrinePlaceRepository;
use Yiggle\Hive\Warehouse\Infrastructure\Picking\WarehousePlaces;
use Yiggle\Hive\Warehouse\Infrastructure\Shop\SoldInTheShop;

/*
 * Warehouse context: what lies where.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Warehouse\\', '../../src/Warehouse/')
        ->exclude([
            __DIR__ . '/../../src/Warehouse/Domain/',
            __DIR__ . '/../../src/Warehouse/Application/Admin/',
            __DIR__ . '/../../src/Warehouse/Application/Places/',
            __DIR__ . '/../../src/Warehouse/Infrastructure/{Picking,Shop,Sulu}/',
            // Who puts goods on a shelf is a user of the admin.
            ...($config['enable_sulu'] ? [] : [
                __DIR__ . '/../../src/Warehouse/Application/Goods/Shelves.php',
                __DIR__ . '/../../src/Warehouse/Application/Overview/',
                __DIR__ . '/../../src/Warehouse/UserInterface/',
            ]),
        ]);
    $services->alias(PlaceRepositoryInterface::class, DoctrinePlaceRepository::class);
    $services->alias(GoodsRepositoryInterface::class, DoctrineGoodsRepository::class);
    $services->alias(WaitingUnitsInterface::class, NobodySells::class);
    if ($builder->has(ShelfPlacesInterface::class)) {
        $services->load('Yiggle\\Hive\\Warehouse\\Infrastructure\\Picking\\', '../../src/Warehouse/Infrastructure/Picking/');
        $services->set(WarehousePlaces::class)
            ->decorate(ShelfPlacesInterface::class);
    }
    if ($builder->has(OrdersToSendInterface::class)) {
        $services->load('Yiggle\\Hive\\Warehouse\\Infrastructure\\Shop\\', '../../src/Warehouse/Infrastructure/Shop/');
        $services->alias(WaitingUnitsInterface::class, SoldInTheShop::class);
    }
    ModuleRoutes::add($builder, admin: [\dirname(__DIR__, 2) . '/src/Warehouse/UserInterface/Controller/Admin/']);

    if ($config['enable_sulu']) {
        $services->load('Yiggle\\Hive\\Warehouse\\Application\\Admin\\MessageHandler\\', '../../src/Warehouse/Application/Admin/MessageHandler/');
        $services->load('Yiggle\\Hive\\Warehouse\\Infrastructure\\Sulu\\', '../../src/Warehouse/Infrastructure/Sulu/');
    }
};
