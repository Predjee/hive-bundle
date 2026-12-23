<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/*
 * The catalogue's admin handlers and API, which the bundle only loads in a Sulu host.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->load(
        'Yiggle\\Hive\\Catalog\\Application\\Admin\\MessageHandler\\',
        '../../src/Catalog/Application/Admin/MessageHandler/'
    )->autowire()->autoconfigure();
    $services->load(
        'Yiggle\\Hive\\Catalog\\UserInterface\\Controller\\Admin\\',
        '../../src/Catalog/UserInterface/Controller/Admin/'
    )->autowire()->autoconfigure();
};
