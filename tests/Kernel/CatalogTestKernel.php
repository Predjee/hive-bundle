<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\CategoryPageController;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\ProductPageController;

/**
 * The catalogue switched on.
 */
class CatalogTestKernel extends MinimalTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_catalog';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);

        $container->loadFromExtension('framework', [
            'enabled_locales' => ['en', 'nl'],
        ]);
        $container->loadFromExtension($this->configurationKey(), [
            'catalog' => [
                'enabled' => true,
                ...$this->catalogOptions(),
            ],
        ]);
        $loader->load(\dirname(__DIR__) . '/config/services_test_catalog.php');
    }

    /**
     * The tests of the catalogue count stock, as with something that sells.
     *
     * @return array<string, mixed>
     */
    protected function catalogOptions(): array
    {
        return [
            'count_stock' => true,
        ];
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-catalog/src/Catalog/UserInterface/Controller/Admin/', 'attribute');
        // As Sulu's routes send them: the pages of a product and of a category.
        $routes->add('test_catalog_product', '/test-catalog/products/{productId}')->controller(ProductPageController::class);
        $routes->add('test_catalog_category', '/test-catalog/categories/{categoryId}')->controller(CategoryPageController::class);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-catalog/src/Catalog/UserInterface/Controller/Website/SearchPageController.php', 'attribute');
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-catalog/src/Catalog/UserInterface/Controller/Website/FinderController.php', 'attribute');
    }
}
