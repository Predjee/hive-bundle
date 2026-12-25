<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Feed\StockFeedInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ItemFeedRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductFormMetadataLoader;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Ordering\Application\Handover\MessageHandler\TellOtherSystemsHandler;
use Yiggle\Hive\Ordering\Infrastructure\Check\OrderHandoverCheck;
use Yiggle\Hive\Ordering\Infrastructure\Scheduler\OrderHandoverTasks;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox\HandoverDetailContributor;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Price\PriceFeedInterface;
use Yiggle\Hive\Tests\Support\Bridge\OutsideOrders;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShop;
use Yiggle\Hive\Tests\Support\Bridge\OutsideStock;

/**
 * The bundle's shop with another shop and an ERP beside it.
 */
final class ShopConnectedTestKernel extends ShopTestKernel
{
    /**
     * What a bridge gets injected.
     */
    private const array BRIDGE_USES = [StockFeedInterface::class, PriceFeedInterface::class, OrdersElsewhereInterface::class, OrderHandlingInterface::class, StockInterface::class, ItemFeedRepositoryInterface::class, ProductRepositoryInterface::class, ProductFormMetadataLoader::class, TranslatorInterface::class];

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
        foreach (self::BRIDGE_USES as $id) {
            $container->setAlias('test.' . $id, $id)->setPublic(true);
        }
        $container->setAlias('test.tell_other_systems', TellOtherSystemsHandler::class)->setPublic(true);
        $container->setAlias('test.order_handover_check', OrderHandoverCheck::class)->setPublic(true);
        $container->setAlias('test.order_handover_tasks', OrderHandoverTasks::class)->setPublic(true);
    }
}
