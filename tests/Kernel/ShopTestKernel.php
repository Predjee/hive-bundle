<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Infrastructure\Check\PricesCheck;

/**
 * The shop switched on, with search.
 */
final class ShopTestKernel extends CatalogSearchTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_shop';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->setAlias('test.shop_availability', ShopAvailability::class)->setPublic(true);
        $container->setAlias('test.shop_prices_check', PricesCheck::class)->setPublic(true);

        $container->loadFromExtension($this->configurationKey(), [
            'commerce' => [
                'enabled' => true,
            ],
            'shop' => [
                'enabled' => true,
            ],
        ]);
    }
}
