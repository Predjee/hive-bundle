<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Forms that take payments and give tickets.
 */
class TicketTestKernel extends MinimalTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_tickets';
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/modules/tickets/src/Ticket/UserInterface/Controller/', 'attribute');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $loader->load(\dirname(__DIR__) . '/config/services_test_tickets.php');
        $container->loadFromExtension($this->configurationKey(), [
            'tickets' => [
                'enabled' => true,
            ],
        ]);
    }
}
