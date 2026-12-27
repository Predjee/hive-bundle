<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/*
 * The admin of the picking, which a project without Sulu does not have; the test kernels run without enable_sulu.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Picking\\Application\\Admin\\MessageHandler\\', '../../packages/hive-picking/src/Picking/Application/Admin/MessageHandler/');
    $services->load('Yiggle\\Hive\\Picking\\Application\\Round\\', '../../packages/hive-picking/src/Picking/Application/Round/{RoundSheet,WaitingOrders}.php');
    $services->load('Yiggle\\Hive\\Picking\\UserInterface\\Controller\\Admin\\', '../../packages/hive-picking/src/Picking/UserInterface/Controller/Admin/');
};
