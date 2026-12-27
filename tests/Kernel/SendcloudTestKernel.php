<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\HiveSendcloud\HiveSendcloudBundle;
use Yiggle\HiveSendcloud\Sendcloud;
use Yiggle\HiveSendcloud\SendcloudCheck;

/**
 * The shop with Sendcloud, as its documentation says it answers.
 */
final class SendcloudTestKernel extends ShopTestKernel
{
    public const string WEBHOOK_KEY = 'a-webhook-key';

    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_sendcloud';
    }

    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new HiveSendcloudBundle();
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-sendcloud/config/routes.php');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(HttpClientInterface::class, MockHttpClient::class)->setPublic(true);
        $container->setAlias('test.sendcloud', Sendcloud::class)->setPublic(true);
        $container->setAlias('test.sendcloud_check', SendcloudCheck::class)->setPublic(true);
        $container->loadFromExtension('framework', [
            'cache' => [
                'app' => 'cache.adapter.array',
            ],
        ]);
        $container->loadFromExtension('hive_sendcloud', [
            'key' => 'a-key',
            'secret' => 'a-secret',
            'webhook_key' => self::WEBHOOK_KEY,
        ]);
    }
}
