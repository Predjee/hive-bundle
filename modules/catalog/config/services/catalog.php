<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivityLogInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\MessageHandler\StartBulkEditMessageHandler;
use Yiggle\Hive\Catalog\Application\Channel\SalesChannelsInterface;
use Yiggle\Hive\Catalog\Application\Connection\NothingSoldHere;
use Yiggle\Hive\Catalog\Application\Connection\SoldHereInterface;
use Yiggle\Hive\Catalog\Application\Feed\NothingUnseen;
use Yiggle\Hive\Catalog\Application\Feed\UnseenSalesInterface;
use Yiggle\Hive\Catalog\Application\Job\Message\RunCatalogJob;
use Yiggle\Hive\Catalog\Application\Product\CatalogReferencesInterface;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Application\Product\Message\RefreshCompleteness;
use Yiggle\Hive\Catalog\Application\Set\SetStock;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Transfer\MessageHandler\StartImportMessageHandler;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCatalogReferences;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Activity\SuluCatalogActivityLog;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\ContentLocales;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Content\ProductLinkProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Content\ProductTeaserProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\AxisValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\FilterValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\ProductTypeValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\PropertyCodeValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\PropertyValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\RoleValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\TabValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Trash\SuluCatalogTrash;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\CatalogSitemapProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\SuluCatalogImages;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\SuluCatalogUrls;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\SuluWebsitePublication;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\WebspaceChannels;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\KernelContentLocales;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\NoCatalogActivityLog;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\NoCatalogImages;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\NoCatalogUrls;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\NoSalesChannels;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\NoWebsite;
use Yiggle\Hive\Catalog\UserInterface\Admin\ProductPublishing;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\CacheReferences;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\CatalogPreviewDefaults;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\CatalogRouteDefaults;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;

/*
 * Catalog context: products, variants, properties and categories.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, catalog: array{enabled: bool, count_stock: ?bool, approval: bool, page_size: int, linked_products: int, picture_format: string}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.catalog.count_stock', $config['catalog']['count_stock']);
    foreach (['page_size', 'linked_products', 'picture_format', 'approval'] as $option) {
        $builder->setParameter('yiggle_hive.catalog.' . $option, $config['catalog'][$option]);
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
            __DIR__ . '/../../src/Catalog/Application/Bulk/Message/',
            __DIR__ . '/../../src/Catalog/Application/Job/Message/',
            __DIR__ . '/../../src/Catalog/UserInterface/Admin/',
            __DIR__ . '/../../src/Catalog/Application/Fit/FinderResult.php',
            __DIR__ . '/../../src/Catalog/Application/Transfer/Message/',
            __DIR__ . '/../../src/Catalog/Application/Transfer/MessageHandler/',
            __DIR__ . '/../../src/Catalog/Application/Bulk/MessageHandler/StartBulkEditMessageHandler.php',
            __DIR__ . '/../../src/Catalog/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Catalog/UserInterface/Controller/',
        ]);
    $services->load('Yiggle\\Hive\\Catalog\\Domain\\Repository\\', '../../src/Catalog/Domain/Repository/');

    $services->alias(CatalogReferencesInterface::class, DoctrineCatalogReferences::class);

    $services->alias(StockInterface::class, SetStock::class);
    $services->alias(UnseenSalesInterface::class, NothingUnseen::class);
    $services->alias(SoldHereInterface::class, NothingSoldHere::class);
    SetupCheckParameters::addQueuedMessages($builder, RefreshCompleteness::class);

    SetupCheckParameters::addQueuedMessages($builder, ProductsChanged::class);
    SetupCheckParameters::addQueuedMessages($builder, RunCatalogJob::class);

    if (! $config['enable_sulu']) {
        $services->alias(ContentLocalesInterface::class, KernelContentLocales::class);
        $services->alias(SalesChannelsInterface::class, NoSalesChannels::class);
        $services->alias(WebsitePublicationInterface::class, NoWebsite::class);
        $services->alias(CatalogUrlsInterface::class, NoCatalogUrls::class);
        $services->alias(CatalogImagesInterface::class, NoCatalogImages::class);
        $services->alias(CatalogActivityLogInterface::class, NoCatalogActivityLog::class);
        $services->alias(CatalogTrashInterface::class, NoCatalogActivityLog::class);

        return;
    }

    $services->alias(ContentLocalesInterface::class, ContentLocales::class);
    $services->alias(SalesChannelsInterface::class, WebspaceChannels::class);
    $services->alias(WebsitePublicationInterface::class, SuluWebsitePublication::class);
    $services->alias(CatalogUrlsInterface::class, SuluCatalogUrls::class);
    $services->alias(CatalogImagesInterface::class, SuluCatalogImages::class);
    $services->alias(CatalogActivityLogInterface::class, SuluCatalogActivityLog::class);
    $services->alias(CatalogTrashInterface::class, SuluCatalogTrash::class);
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Catalog/UserInterface/Controller/Website/'], admin: [\dirname(__DIR__, 2) . '/src/Catalog/UserInterface/Controller/Admin/']);
    $services->load('Yiggle\\Hive\\Catalog\\Infrastructure\\Sulu\\', '../../src/Catalog/Infrastructure/Sulu/')
        ->exclude([__DIR__ . '/../../src/Catalog/Infrastructure/Sulu/Metadata/RoleValuesProvider.php']);
    foreach (AttributeRole::cases() as $role) {
        $services->set(RoleValuesProvider::serviceId($role), RoleValuesProvider::class)
            ->arg('$role', $role)
            ->public();
    }
    $services->get(CatalogSitemapProvider::class)->tag('sulu.sitemap.provider');
    $services->get(ProductTeaserProvider::class)->tag('sulu.teaser.provider', [
        'alias' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
    ]);
    $services->get(ProductLinkProvider::class)->tag('sulu.link.provider', [
        'alias' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
    ]);
    $services->set(ProductPublishing::class);
    $services->load('Yiggle\\Hive\\Catalog\\UserInterface\\Controller\\Admin\\', '../../src/Catalog/UserInterface/Controller/Admin/');
    $services->load('Yiggle\\Hive\\Catalog\\UserInterface\\Controller\\Website\\', '../../src/Catalog/UserInterface/Controller/Website/');
    $services->remove(CatalogPreviewDefaults::class);
    foreach ([
        CatalogAdminKeys::RESOURCE_KEY_PRODUCTS => 'products',
        CatalogAdminKeys::RESOURCE_KEY_CATEGORIES => 'categories',
    ] as $resourceKey => $factory) {
        $services->set('yiggle_hive.catalog.preview.' . $factory, CatalogPreviewDefaults::class)
            ->factory([CatalogPreviewDefaults::class, $factory])
            ->tag('sulu_preview.object_provider', [
                'provider-key' => $resourceKey,
            ]);
    }
    $services->get(CatalogRouteDefaults::class)
        ->tag(CatalogRouteDefaults::TAG, [
            'resource_key' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
        ])
        ->tag(CatalogRouteDefaults::TAG, [
            'resource_key' => CatalogAdminKeys::RESOURCE_KEY_CATEGORIES,
        ]);
    // Without Sulu's HTTP cache the pages are simply not tagged.
    $services->get(CacheReferences::class)->arg('$store', service('sulu_http_cache.reference_store')->nullOnInvalid());
    // Sulu reads the choices through an expression in the form metadata, so the providers are public.
    foreach ([ProductTypeValuesProvider::class, TabValuesProvider::class, PropertyValuesProvider::class, AxisValuesProvider::class, FilterValuesProvider::class] as $provider) {
        $services->get($provider)->public();
    }
    $services->alias(BulkFields::PROPERTY_CHOICES, PropertyCodeValuesProvider::class)->public();
    // Admin writes are handled on sulu_message_bus, which only exists in a Sulu host.
    $services->load('Yiggle\\Hive\\Catalog\\Application\\Admin\\MessageHandler\\', '../../src/Catalog/Application/Admin/MessageHandler/');
    $services->set(StartBulkEditMessageHandler::class);
    $services->set(StartImportMessageHandler::class);
};
