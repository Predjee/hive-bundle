<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SchemaMetadataProvider;
use Sulu\Bundle\AdminBundle\Metadata\SchemaMetadata\PropertyMetadataMapperRegistry;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivityLogInterface;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Bulk\MessageHandler\StartBulkEditMessageHandler;
use Yiggle\Hive\Catalog\Application\Category\CategoryPreviewInterface;
use Yiggle\Hive\Catalog\Application\Channel\SalesChannelsInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductRestore;
use Yiggle\Hive\Catalog\Application\Product\ProductSnapshots;
use Yiggle\Hive\Catalog\Application\Product\ProductTitle;
use Yiggle\Hive\Catalog\Application\Product\ProductValues;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\Set\SetStock;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Sync\ProductSynchroniser;
use Yiggle\Hive\Catalog\Application\Sync\ProductSyncInterface;
use Yiggle\Hive\Catalog\Application\Transfer\MessageHandler\StartImportMessageHandler;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewProvider;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogFilters;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCategoryPreview;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineCategoryRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductPreview;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductReferenceRows;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductRepository;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineShownProductsQuery;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineStockRepository;
use Yiggle\Hive\Catalog\Infrastructure\Search\SealCatalogSearch;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\ProductsList;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductExtensionSections;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductFormMetadataLoader;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\PropertyFieldMetadata;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\KernelContentLocales;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\NoCatalogImages;
use Yiggle\Hive\Catalog\UserInterface\Admin\ProductPublishing;
use Yiggle\Hive\Tests\Support\Catalog\AdminFormMetadataProvider;
use Yiggle\Hive\Tests\Support\Catalog\PlateLookup;
use Yiggle\Hive\Tests\Support\Catalog\RecordingCatalogActivityLog;
use Yiggle\Hive\Tests\Support\Catalog\RecordingWebsite;
use Yiggle\Hive\Tests\Support\Catalog\TestCatalogNumber;
use Yiggle\Hive\Tests\Support\Catalog\TestItemFields;
use Yiggle\Hive\Tests\Support\Catalog\TestProductTab;
use Yiggle\Hive\Tests\Support\Catalog\TestSalesChannels;

/*
 * The catalogue's admin handlers and API, which the bundle only loads in a Sulu host.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->load(
        'Yiggle\\Hive\\Catalog\\Application\\Admin\\MessageHandler\\',
        '../../packages/hive-catalog/src/Catalog/Application/Admin/MessageHandler/'
    )->autowire()->autoconfigure();
    $services->set(StartBulkEditMessageHandler::class)->autowire()->autoconfigure();
    $services->set(StartImportMessageHandler::class)->autowire()->autoconfigure();
    $services->set(RecordingCatalogActivityLog::class)->public();
    $services->alias(CatalogActivityLogInterface::class, RecordingCatalogActivityLog::class);
    $services->set(ProductSnapshots::class)->autowire()->public();
    $services->set(ProductRestore::class)->autowire()->public();
    $services->set(\Yiggle\Hive\Catalog\Application\Product\ProductSideRecords::class)->autowire()->public();
    $services->set(CatalogActivities::class)->autowire()->public();
    $services->set(ProductTitle::class)->autowire()->public();
    $services->set(CatalogFilters::class)->autowire()->public();
    $services->set(DoctrineProductReferenceRows::class)->autowire()->public();
    $services->alias(CategoryRepositoryInterface::class, DoctrineCategoryRepository::class)->public();
    $services->alias(ProductRepositoryInterface::class, DoctrineProductRepository::class)->public();
    $services->alias(StockInterface::class, SetStock::class)->public();
    $services->set(RecordingWebsite::class)->public();
    $services->alias(WebsitePublicationInterface::class, RecordingWebsite::class);
    $services->alias(ProductSyncInterface::class, ProductSynchroniser::class)->public();
    $services->alias(\Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface::class, \Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductSeoRepository::class)->public();
    $services->alias(ProductPreviewInterface::class, DoctrineProductPreview::class)->public();
    $services->alias(CategoryPreviewInterface::class, DoctrineCategoryPreview::class)->public();
    $services->alias(StockRepositoryInterface::class, DoctrineStockRepository::class)->public();
    $services->alias(ContentLocalesInterface::class, KernelContentLocales::class)->public();
    $services->set(TestSalesChannels::class)->public();
    $services->alias(SalesChannelsInterface::class, TestSalesChannels::class);
    $services->alias(TranslatorInterface::class, 'translator')->public();
    // Read by the tests before anything in the bundle uses it.
    $services->set(ProductValues::class)->autowire()->public();
    $services->alias(ProductViewProviderInterface::class, ProductViewProvider::class)->public();
    $services->set(TestProductTab::class)->autowire()->autoconfigure();
    $services->set(TestItemFields::class)->autowire()->autoconfigure();
    $services->set(TestCatalogNumber::class)->autowire()->autoconfigure();
    $services->set(PlateLookup::class)->autowire()->autoconfigure();
    $services->load(
        'Yiggle\\Hive\\Catalog\\UserInterface\\Controller\\Website\\',
        '../../packages/hive-catalog/src/Catalog/UserInterface/Controller/Website/'
    )->autowire()->autoconfigure();
    $services->remove(\Yiggle\Hive\Catalog\UserInterface\Controller\Website\CatalogPreviewDefaults::class);
    $services->alias(ShownProductsQueryInterface::class, DoctrineShownProductsQuery::class)->public();
    $services->alias(CatalogSearchInterface::class, SealCatalogSearch::class)->public();
    $services->alias(CatalogImagesInterface::class, NoCatalogImages::class);
    // Sulu's admin is not booted in the test kernel; the schema of a form is built without its field types.
    $services->set('sulu_admin.schema_metadata_provider', SchemaMetadataProvider::class)
        ->args([inline_service(PropertyMetadataMapperRegistry::class)->args([inline_service(ServiceLocator::class)->args([[]])])]);
    $services->set(PropertyFieldMetadata::class)->autowire();
    $services->alias('test.property_fields', PropertyFieldMetadata::class)->public();
    $services->set('sulu_admin.form_metadata_provider', AdminFormMetadataProvider::class)->autowire();
    $services->set(ProductExtensionSections::class)->autowire();
    $services->set(ProductFormMetadataLoader::class)->autowire()->public();
    $services->set(ProductsList::class)->autowire()->public();
    $services->set(ProductPublishing::class)->autowire()->autoconfigure();
    $services->load(
        'Yiggle\\Hive\\Catalog\\UserInterface\\Controller\\Admin\\',
        '../../packages/hive-catalog/src/Catalog/UserInterface/Controller/Admin/'
    )->autowire()->autoconfigure();
};
