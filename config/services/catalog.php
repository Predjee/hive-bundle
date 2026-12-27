<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivityLogInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\MessageHandler\StartBulkEditMessageHandler;
use Yiggle\Hive\Catalog\Application\Category\CategoryPreviewInterface;
use Yiggle\Hive\Catalog\Application\Channel\SalesChannelsInterface;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedOffers;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedOffersInterface;
use Yiggle\Hive\Catalog\Application\Connection\NothingSoldHere;
use Yiggle\Hive\Catalog\Application\Connection\SoldHereInterface;
use Yiggle\Hive\Catalog\Application\Feed\ItemFeeds;
use Yiggle\Hive\Catalog\Application\Feed\ItemFeedsInterface;
use Yiggle\Hive\Catalog\Application\Feed\NothingUnseen;
use Yiggle\Hive\Catalog\Application\Feed\StockFeed;
use Yiggle\Hive\Catalog\Application\Feed\StockFeedInterface;
use Yiggle\Hive\Catalog\Application\Feed\UnseenSalesInterface;
use Yiggle\Hive\Catalog\Application\Fit\SubjectsInterface;
use Yiggle\Hive\Catalog\Application\Job\Message\RunCatalogJob;
use Yiggle\Hive\Catalog\Application\Measurement\MeasurementRegistry;
use Yiggle\Hive\Catalog\Application\Measurement\MeasurementUnitsInterface;
use Yiggle\Hive\Catalog\Application\Product\CatalogReferencesInterface;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Application\Product\Message\RefreshCompleteness;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectory;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductFilesInterface;
use Yiggle\Hive\Catalog\Application\Product\UniqueValuesInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\Set\SetContents;
use Yiggle\Hive\Catalog\Application\Set\SetContentsInterface;
use Yiggle\Hive\Catalog\Application\Set\SetParts;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Catalog\Application\Set\SetStock;
use Yiggle\Hive\Catalog\Application\Stock\LowStockLevelsInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Sync\ProductSynchroniser;
use Yiggle\Hive\Catalog\Application\Sync\ProductSyncInterface;
use Yiggle\Hive\Catalog\Application\Transfer\ImportFilesInterface;
use Yiggle\Hive\Catalog\Application\Transfer\MessageHandler\StartImportMessageHandler;
use Yiggle\Hive\Catalog\Application\View\LinkedProducts;
use Yiggle\Hive\Catalog\Application\View\LinkedProductsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewProvider;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Application\Website\OfferChanges;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Catalog\Application\Website\ProductCollections;
use Yiggle\Hive\Catalog\Application\Website\ProductCollectionsInterface;
use Yiggle\Hive\Catalog\Application\Website\ProductPages;
use Yiggle\Hive\Catalog\Application\Website\ProductPagesInterface;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CompletenessRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\HiddenChannelRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ItemFeedRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\PlacementRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductDraftRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSyncRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\SetPartRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineAttributeGroupRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineAttributeRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCatalogJobRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCatalogReferences;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCatalogUsage;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCategoryPreview;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCategoryRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCompletenessRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineHiddenChannelRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineItemFeedRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineLowStockLevels;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrinePlacementRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductDraftRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductFiles;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductListQuery;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductPreview;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductSeoRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductSyncRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductTypeRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineSetPartRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineShownProductsQuery;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineStockRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineSubjects;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineUniqueValues;
use Yiggle\Hive\Catalog\Infrastructure\Search\SealCatalogIndex;
use Yiggle\Hive\Catalog\Infrastructure\Search\SealCatalogSearch;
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
use Yiggle\Hive\Catalog\Infrastructure\Transfer\LocalImportFiles;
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
            __DIR__ . '/../../src/Catalog/Application/Draft/FormChanges.php',
            __DIR__ . '/../../src/Catalog/UserInterface/Admin/',
            __DIR__ . '/../../src/Catalog/Application/Connection/ConnectedOffer.php',
            __DIR__ . '/../../src/Catalog/Application/Feed/{FedItem,FeedReport}.php',
            __DIR__ . '/../../src/Catalog/Application/Fit/{FinderAnswer,FinderQuestion,FinderResult,FinderStep,FinderView,FitView,FoundByLookup,Subject,SubjectSearch}.php',
            __DIR__ . '/../../src/Catalog/Application/Stock/ConnectedCount.php',
            __DIR__ . '/../../src/Catalog/Infrastructure/Symfony/WhatIsSoldPass.php',
            __DIR__ . '/../../src/Catalog/Application/Job/ItemRefused.php',
            __DIR__ . '/../../src/Catalog/Application/Transfer/Message/',
            __DIR__ . '/../../src/Catalog/Application/Transfer/MessageHandler/',
            __DIR__ . '/../../src/Catalog/Application/Transfer/TransferColumn.php',
            __DIR__ . '/../../src/Catalog/Application/Activity/CatalogActivity.php',
            __DIR__ . '/../../src/Catalog/Application/Bulk/MessageHandler/StartBulkEditMessageHandler.php',
            __DIR__ . '/../../src/Catalog/Application/Bulk/ProductEditor.php',
            __DIR__ . '/../../src/Catalog/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Catalog/UserInterface/Controller/',
        ]);

    $services->alias(AttributeGroupRepositoryInterface::class, DoctrineAttributeGroupRepository::class);
    $services->alias(AttributeRepositoryInterface::class, DoctrineAttributeRepository::class);
    $services->alias(ProductTypeRepositoryInterface::class, DoctrineProductTypeRepository::class);
    $services->alias(CatalogUsageInterface::class, DoctrineCatalogUsage::class);
    $services->alias(ProductRepositoryInterface::class, DoctrineProductRepository::class);
    $services->alias(CatalogReferencesInterface::class, DoctrineCatalogReferences::class);
    $services->alias(UniqueValuesInterface::class, DoctrineUniqueValues::class);
    $services->alias(ProductListQueryInterface::class, DoctrineProductListQuery::class);

    $services->alias(CompletenessRepositoryInterface::class, DoctrineCompletenessRepository::class);
    $services->alias(CategoryRepositoryInterface::class, DoctrineCategoryRepository::class);
    $services->alias(StockRepositoryInterface::class, DoctrineStockRepository::class);
    $services->alias(HiddenChannelRepositoryInterface::class, DoctrineHiddenChannelRepository::class);
    $services->alias(ProductDraftRepositoryInterface::class, DoctrineProductDraftRepository::class);
    $services->alias(ProductSeoRepositoryInterface::class, DoctrineProductSeoRepository::class);
    $services->alias(StockInterface::class, SetStock::class);
    $services->alias(SetPartsInterface::class, SetParts::class);
    $services->alias(SetContentsInterface::class, SetContents::class);
    $services->alias(SetPartRepositoryInterface::class, DoctrineSetPartRepository::class);
    $services->alias(ItemFeedsInterface::class, ItemFeeds::class);
    $services->alias(ItemFeedRepositoryInterface::class, DoctrineItemFeedRepository::class);
    $services->alias(StockFeedInterface::class, StockFeed::class);
    $services->alias(UnseenSalesInterface::class, NothingUnseen::class);
    $services->alias(LowStockLevelsInterface::class, DoctrineLowStockLevels::class);
    $services->alias(ProductDirectoryInterface::class, ProductDirectory::class);
    $services->alias(ProductFilesInterface::class, DoctrineProductFiles::class);
    $services->alias(ProductCollectionsInterface::class, ProductCollections::class);
    $services->alias(ProductPagesInterface::class, ProductPages::class);
    $services->alias(SoldHereInterface::class, NothingSoldHere::class);
    $services->alias(ConnectedOffersInterface::class, ConnectedOffers::class);
    $services->alias(ProductSyncInterface::class, ProductSynchroniser::class);
    $services->alias(ProductSyncRepositoryInterface::class, DoctrineProductSyncRepository::class);
    $services->alias(OfferChangesInterface::class, OfferChanges::class);
    $services->alias(PlacementRepositoryInterface::class, DoctrinePlacementRepository::class);
    $services->alias(ProductViewProviderInterface::class, ProductViewProvider::class);
    $services->alias(ProductViewsInterface::class, ProductViewProvider::class);
    $services->alias(LinkedProductsInterface::class, LinkedProducts::class);
    $services->alias(SubjectsInterface::class, DoctrineSubjects::class);
    $services->alias(ProductPreviewInterface::class, DoctrineProductPreview::class);
    $services->alias(CategoryPreviewInterface::class, DoctrineCategoryPreview::class);
    SetupCheckParameters::addQueuedMessages($builder, RefreshCompleteness::class);

    $services->alias(ShownProductsQueryInterface::class, DoctrineShownProductsQuery::class);
    $services->alias(CatalogSearchInterface::class, SealCatalogSearch::class);
    $services->alias(CatalogIndexInterface::class, SealCatalogIndex::class);
    SetupCheckParameters::addQueuedMessages($builder, ProductsChanged::class);
    $services->alias(CatalogJobRepositoryInterface::class, DoctrineCatalogJobRepository::class);
    $services->alias(ImportFilesInterface::class, LocalImportFiles::class);
    SetupCheckParameters::addQueuedMessages($builder, RunCatalogJob::class);

    $services->alias(MeasurementUnitsInterface::class, MeasurementRegistry::class);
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
