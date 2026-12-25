<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrinePriceRepository;

/*
 * Shop context: selling catalogue items. Registers nothing while yiggle_hive.shop.enabled is false.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{shop: array{enabled: bool, currency: string}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.shop.enabled', $config['shop']['enabled']);
    $builder->setParameter('yiggle_hive.shop.currency', $config['shop']['currency']);
    if (! $config['shop']['enabled']) {
        return;
    }

    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Shop\\', '../../src/Shop/')
        ->exclude([__DIR__ . '/../../src/Shop/Domain/']);
    $services->alias(PriceRepositoryInterface::class, DoctrinePriceRepository::class);
};
