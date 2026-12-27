<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/*
 * The admin of the contacts, which a project without Sulu does not have; the test kernels run without enable_sulu.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Crm\\Application\\Admin\\MessageHandler\\', '../../modules/crm/src/Crm/Application/Admin/MessageHandler/');
    $services->load('Yiggle\\Hive\\Crm\\UserInterface\\Controller\\Admin\\', '../../modules/crm/src/Crm/UserInterface/Controller/Admin/');
};
