<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/*
 * The admin of the warehouse, which a project without Sulu does not have; the test kernels run without enable_sulu.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Warehouse\\Application\\Admin\\MessageHandler\\', '../../modules/warehouse/src/Warehouse/Application/Admin/MessageHandler/');
    $services->load('Yiggle\\Hive\\Warehouse\\Application\\Goods\\', '../../modules/warehouse/src/Warehouse/Application/Goods/{Shelves}.php');
    $services->load('Yiggle\\Hive\\Warehouse\\Application\\Overview\\', '../../modules/warehouse/src/Warehouse/Application/Overview/');
    $services->load('Yiggle\\Hive\\Warehouse\\UserInterface\\Controller\\Admin\\', '../../modules/warehouse/src/Warehouse/UserInterface/Controller/Admin/');
};
