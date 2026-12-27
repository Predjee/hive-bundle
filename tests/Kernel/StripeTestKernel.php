<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\HiveStripe\HiveStripeBundle;
use Yiggle\HiveStripe\Stripe;
use Yiggle\HiveStripe\StripeCheck;

/**
 * The shop with Stripe, as its documentation says it answers.
 */
final class StripeTestKernel extends ShopTestKernel
{
    public const string WEBHOOK_SECRET = 'whsec_test';

    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_stripe';
    }

    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new HiveStripeBundle();
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-stripe/config/routes.php');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(HttpClientInterface::class, MockHttpClient::class)->setPublic(true);
        $container->setAlias('test.stripe', Stripe::class)->setPublic(true);
        $container->setAlias('test.stripe_check', StripeCheck::class)->setPublic(true);
        $container->loadFromExtension('framework', [
            'cache' => [
                // An array forgets between two requests.
                'app' => 'cache.adapter.filesystem',
            ],
        ]);
        $container->loadFromExtension('hive_stripe', [
            'key' => 'a-key',
            'webhook_secret' => self::WEBHOOK_SECRET,
        ]);
    }
}
