<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;

/*
 * Catalog context: products, variants, properties and categories. Registers nothing while yiggle_hive.catalog.enabled
 * is false.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, catalog: array{enabled: bool}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.catalog.enabled', $config['catalog']['enabled']);
    if (! $config['catalog']['enabled']) {
        return;
    }

    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Yiggle\\Hive\\Catalog\\', '../../src/Catalog/')
        ->exclude([
            __DIR__ . '/../../src/Catalog/Infrastructure/Sulu/',
        ]);

    if (! $config['enable_sulu']) {
        return;
    }

    $services->load('Yiggle\\Hive\\Catalog\\Infrastructure\\Sulu\\', '../../src/Catalog/Infrastructure/Sulu/');
};
