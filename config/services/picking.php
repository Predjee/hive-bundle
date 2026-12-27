<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Picking\Application\Items\ItemsInterface;
use Yiggle\Hive\Picking\Application\Items\NoItems;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Picking\Domain\Repository\ShelfPlaceRepositoryInterface;
use Yiggle\Hive\Picking\Infrastructure\Catalog\CatalogItems;
use Yiggle\Hive\Picking\Infrastructure\Doctrine\DoctrinePickRoundRepository;
use Yiggle\Hive\Picking\Infrastructure\Doctrine\DoctrineShelfPlaceRepository;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;

/*
 * Picking context: goods off the shelves.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, picking: array{enabled: bool, orders_per_round: int, keep_days: int}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.picking.orders_per_round', $config['picking']['orders_per_round']);
    $builder->setParameter('yiggle_hive.picking.keep_days', $config['picking']['keep_days']);
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Picking\\', '../../src/Picking/')
        ->exclude([
            __DIR__ . '/../../src/Picking/Domain/',
            __DIR__ . '/../../src/Picking/Application/Admin/',
            __DIR__ . '/../../src/Picking/Application/Cleanup/',
            __DIR__ . '/../../src/Picking/Application/{Items/Item,Orders/BoxLabel,Orders/Clues,Orders/Destination,Orders/GoodsToPick,Orders/OrderToPick,Orders/OrdersOutOfReach,Orders/PackedBox}.php',
            __DIR__ . '/../../src/Picking/Infrastructure/{Catalog,Shop}/',
            __DIR__ . '/../../src/Picking/Infrastructure/Scheduler/',
            __DIR__ . '/../../src/Picking/Infrastructure/Sulu/',
            // Who picks is a user of the admin.
            ...($config['enable_sulu'] ? [] : [
                __DIR__ . '/../../src/Picking/Application/Round/{RoundSheet,WaitingOrders}.php',
                __DIR__ . '/../../src/Picking/UserInterface/',
            ]),
        ]);
    $services->alias(PickRoundRepositoryInterface::class, DoctrinePickRoundRepository::class);
    $services->alias(ShelfPlaceRepositoryInterface::class, DoctrineShelfPlaceRepository::class);
    $services->alias(ShelfPlacesInterface::class, DoctrineShelfPlaceRepository::class);
    $services->alias(ItemsInterface::class, NoItems::class);
    if ($builder->has(ProductDirectoryInterface::class)) {
        $services->load('Yiggle\\Hive\\Picking\\Infrastructure\\Catalog\\', '../../src/Picking/Infrastructure/Catalog/');
        $services->alias(ItemsInterface::class, CatalogItems::class);
    }
    if ($builder->has(OrdersToSendInterface::class)) {
        $services->load('Yiggle\\Hive\\Picking\\Infrastructure\\Shop\\', '../../src/Picking/Infrastructure/Shop/');
    }
    ModuleRoutes::add($builder, admin: [\dirname(__DIR__, 2) . '/src/Picking/UserInterface/Controller/Admin/']);
    if (interface_exists(ScheduleProviderInterface::class)) {
        $services->load('Yiggle\\Hive\\Picking\\Infrastructure\\Scheduler\\', '../../src/Picking/Infrastructure/Scheduler/');
    }

    if ($config['enable_sulu']) {
        $services->load('Yiggle\\Hive\\Picking\\Application\\Admin\\MessageHandler\\', '../../src/Picking/Application/Admin/MessageHandler/');
        $services->load('Yiggle\\Hive\\Picking\\Infrastructure\\Sulu\\', '../../src/Picking/Infrastructure/Sulu/');
    }
};
