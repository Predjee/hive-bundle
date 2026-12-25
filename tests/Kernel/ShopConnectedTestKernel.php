<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Ordering\Application\Handover\MessageHandler\TellOtherSystemsHandler;
use Yiggle\Hive\Ordering\Infrastructure\Check\OrderHandoverCheck;
use Yiggle\Hive\Ordering\Infrastructure\Scheduler\OrderHandoverTasks;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox\HandoverDetailContributor;
use Yiggle\Hive\Tests\Support\Bridge\OutsideOrders;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShop;
use Yiggle\Hive\Tests\Support\Bridge\OutsideStock;

/**
 * The bundle's shop with another shop and an ERP beside it.
 */
final class ShopConnectedTestKernel extends ShopTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_connected';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(OutsideShop::class)->setPublic(true)->setAutoconfigured(true);
        $container->register(OutsideStock::class)->setPublic(true)->setAutoconfigured(true);
        $container->register(OutsideOrders::class)->setPublic(true)->setAutoconfigured(true);
        $container->register(HandoverDetailContributor::class)->setAutowired(true)->setAutoconfigured(true);
        $container->setAlias('test.tell_other_systems', TellOtherSystemsHandler::class)->setPublic(true);
        $container->setAlias('test.order_handover_check', OrderHandoverCheck::class)->setPublic(true);
        $container->setAlias('test.order_handover_tasks', OrderHandoverTasks::class)->setPublic(true);
    }
}
