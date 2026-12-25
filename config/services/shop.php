<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Yiggle\Hive\Shop\Application\Catalog\TermsFields;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrinePriceRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineTermsRepository;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\TaxChoicesProvider;

/*
 * Shop context: selling catalogue items. Registers nothing while yiggle_hive.shop.enabled is false.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, shop: array{enabled: bool, currency: string}} $config */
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
        ->exclude([
            __DIR__ . '/../../src/Shop/Domain/',
            __DIR__ . '/../../src/Shop/Infrastructure/Sulu/',
        ]);
    $services->alias(PriceRepositoryInterface::class, DoctrinePriceRepository::class);
    $services->alias(TermsRepositoryInterface::class, DoctrineTermsRepository::class);

    if (! $config['enable_sulu']) {
        return;
    }

    $services->load('Yiggle\\Hive\\Shop\\Infrastructure\\Sulu\\', '../../src/Shop/Infrastructure/Sulu/');
    // Sulu reads the choices through an expression in the form metadata, so the provider is public.
    $services->alias(TermsFields::TAX_CHOICES, TaxChoicesProvider::class)->public();
};
