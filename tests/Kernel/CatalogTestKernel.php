<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * The catalogue switched on.
 */
final class CatalogTestKernel extends MinimalTestKernel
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
            ],
        ]);
        $loader->load(\dirname(__DIR__) . '/config/services_test_catalog.php');
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/src/Catalog/UserInterface/Controller/Admin/', 'attribute');
    }
}
