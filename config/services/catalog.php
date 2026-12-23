<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineAttributeGroupRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineAttributeRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCatalogUsage;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductTypeRepository;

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

    $builder->registerAttributeForAutoconfiguration(
        AsAttributeType::class,
        static function (ChildDefinition $definition, AsAttributeType $attribute): void {
            $definition->addTag(AsAttributeType::TAG, [
                'key' => $attribute->key,
            ]);
        }
    );
    $builder->registerAttributeForAutoconfiguration(
        AsMeasurementFamily::class,
        static function (ChildDefinition $definition, AsMeasurementFamily $attribute): void {
            $definition->addTag(AsMeasurementFamily::TAG, [
                'key' => $attribute->key,
            ]);
        }
    );

    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Yiggle\\Hive\\Catalog\\', '../../src/Catalog/')
        ->exclude([
            __DIR__ . '/../../src/Catalog/Domain/',
            __DIR__ . '/../../src/Catalog/Application/Admin/Message/',
            __DIR__ . '/../../src/Catalog/Application/Admin/MessageHandler/',
            __DIR__ . '/../../src/Catalog/Infrastructure/Sulu/',
        ]);

    $services->alias(AttributeGroupRepositoryInterface::class, DoctrineAttributeGroupRepository::class);
    $services->alias(AttributeRepositoryInterface::class, DoctrineAttributeRepository::class);
    $services->alias(ProductTypeRepositoryInterface::class, DoctrineProductTypeRepository::class);
    $services->alias(CatalogUsageInterface::class, DoctrineCatalogUsage::class);

    if (! $config['enable_sulu']) {
        return;
    }

    $services->load('Yiggle\\Hive\\Catalog\\Infrastructure\\Sulu\\', '../../src/Catalog/Infrastructure/Sulu/');
    // Admin writes are handled on sulu_message_bus, which only exists in a Sulu host.
    $services->load('Yiggle\\Hive\\Catalog\\Application\\Admin\\MessageHandler\\', '../../src/Catalog/Application/Admin/MessageHandler/');
};
