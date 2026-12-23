<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Tests\Support\Shared\InMemoryTransportFactory;

/**
 * The site mails through `main`, Yiggle Hive through `hive`.
 */
final class HiveTransportTestKernel extends MinimalTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_hive_transport';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);

        $container->setDefinition(InMemoryTransportFactory::class, new ChildDefinition('mailer.transport_factory.abstract'))
            ->setClass(InMemoryTransportFactory::class)
            ->addTag('mailer.transport_factory');
        $container->loadFromExtension('framework', [
            'mailer' => [
                'dsn' => null,
                'transports' => [
                    'main' => 'memory://main',
                    'hive' => 'memory://hive',
                ],
            ],
        ]);
        $container->loadFromExtension($this->configurationKey(), [
            'mail' => [
                'transport' => 'hive',
            ],
        ]);
    }
}
