<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;

/**
 * The shop on MySQL, for its concurrency tests.
 */
final class MySqlShopTestKernel extends CatalogTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_shop_mysql';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->setAlias('test.shop_availability', ShopAvailability::class)->setPublic(true);
        $container->setAlias('test.order_handling', OrderHandlingInterface::class)->setPublic(true);
        $container->setAlias('test.pick_rounds', PickRoundRepositoryInterface::class)->setPublic(true);
        $container->loadFromExtension($this->configurationKey(), [
            'commerce' => [
                'enabled' => true,
            ],
            'shop' => [
                'enabled' => true,
            ],
            'picking' => [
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
