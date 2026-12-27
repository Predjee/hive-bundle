<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;

/**
 * The warehouse on MySQL, for its concurrency tests.
 */
final class MySqlWarehouseTestKernel extends CatalogTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_warehouse_mysql';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->setAlias('test.warehouse_goods', GoodsRepositoryInterface::class)->setPublic(true);
        $container->loadFromExtension($this->configurationKey(), [
            'warehouse' => [
                'enabled' => true,
            ],
        ]);
        $container->loadFromExtension('doctrine', [
            'dbal' => [
                'url' => '%env(' . MigrationDatabase::ENV . ')%',
            ],
        ]);
    }
}
