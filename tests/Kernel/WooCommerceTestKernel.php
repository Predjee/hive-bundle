<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Ordering\Application\Handover\OutgoingOrders;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\HiveWooCommerce\Feed\WooCommerceFeed;
use Yiggle\HiveWooCommerce\HiveWooCommerceBundle;
use Yiggle\HiveWooCommerce\Order\WooCommerceOrders;
use Yiggle\HiveWooCommerce\WooCommerceCheck;

/**
 * The shop with a real WooCommerce beside it.
 */
final class WooCommerceTestKernel extends ShopTestKernel
{
    public const string WEBHOOK_SECRET = 'a-webhook-secret';

    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_woocommerce';
    }

    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new HiveWooCommerceBundle();
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-woocommerce/config/routes.php');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        // The container has no certificate: this header makes WordPress accept the key as over https.
        $container->register(HttpClientInterface::class, HttpClientInterface::class)
            ->setFactory([HttpClient::class, 'create'])
            ->setArguments([[
                'headers' => [
                    'X-Forwarded-Proto' => 'https',
                ],
            ]]);
        $container->setAlias('test.woocommerce_feed', WooCommerceFeed::class)->setPublic(true);
        $container->setAlias('test.outgoing_orders', OutgoingOrders::class)->setPublic(true);
        $container->setAlias('test.woocommerce_orders', WooCommerceOrders::class)->setPublic(true);
        foreach ([StockInterface::class, FulfilmentRepositoryInterface::class] as $id) {
            $container->setAlias('test.' . $id, $id)->setPublic(true);
        }
        $container->setAlias('test.woocommerce_check', WooCommerceCheck::class)->setPublic(true);
        $container->loadFromExtension('hive_woocommerce', [
            'url' => '%env(HIVE_TEST_WOO_URL)%',
            'key' => '%env(HIVE_TEST_WOO_KEY)%',
            'secret' => '%env(HIVE_TEST_WOO_SECRET)%',
            'webhook_secret' => self::WEBHOOK_SECRET,
            'prices' => true,
        ]);
    }
}
