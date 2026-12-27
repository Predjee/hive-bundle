<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Tests\Support\Picking\OrdersOfAnotherShop;

/**
 * A warehouse that sends the orders of our shop and of another one.
 */
final class PickingForTwoShopsTestKernel extends PickingTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_two_shops';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(OrdersOfAnotherShop::class)->setAutoconfigured(true)->setPublic(true);
    }
}
