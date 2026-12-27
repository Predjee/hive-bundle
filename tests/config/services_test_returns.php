<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/*
 * The admin of the returns, which a project without Sulu does not have; the test kernels run without enable_sulu.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Returns\\Application\\Admin\\', '../../modules/shop/src/Returns/Application/Admin/');
    $services->load('Yiggle\\Hive\\Returns\\UserInterface\\Controller\\Admin\\', '../../modules/shop/src/Returns/UserInterface/Controller/Admin/');
    $services->load('Yiggle\\Hive\\Returns\\Infrastructure\\Sulu\\Inbox\\', '../../modules/shop/src/Returns/Infrastructure/Sulu/Inbox/')->public();
};
