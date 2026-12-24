<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;

/**
 * The catalogue on MySQL, with MySQL's own count of changed rows, for its concurrency tests.
 */
final class MySqlCatalogTestKernel extends CatalogTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_mysql';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('doctrine', [
            'dbal' => [
                'url' => '%env(' . MigrationDatabase::ENV . ')%',
            ],
        ]);
    }
}
