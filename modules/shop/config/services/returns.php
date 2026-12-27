<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Yiggle\Hive\Returns\Infrastructure\Sulu\Metadata\ReturnLabelValuesProvider;
use Yiggle\Hive\Returns\UserInterface\Website\ReturnGuard;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;

/*
 * Returns context: goods that come back from customers.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, shop: array{returns: bool}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    if (! $config['shop']['returns']) {
        return;
    }
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Yiggle\\Hive\\Returns\\', '../../src/Returns/')
        ->exclude([
            __DIR__ . '/../../src/Returns/Domain/',
            __DIR__ . '/../../src/Returns/Application/Admin/',
            __DIR__ . '/../../src/Returns/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Returns/UserInterface/Controller/Admin/',
        ]);
    $services->load('Yiggle\\Hive\\Returns\\Domain\\Repository\\', '../../src/Returns/Domain/Repository/');
    $services->set(ReturnGuard::LIMITER, RateLimiterFactory::class)
        ->args([RateLimitPolicy::of(ReturnGuard::LIMITER, 20, 3600), service(RateLimitPolicy::STORAGE), service('lock.factory')]);
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Returns/UserInterface/Controller/Website/'], admin: [\dirname(__DIR__, 2) . '/src/Returns/UserInterface/Controller/Admin/']);

    if (! $config['enable_sulu']) {
        return;
    }
    $services->load('Yiggle\\Hive\\Returns\\Application\\Admin\\', '../../src/Returns/Application/Admin/');
    $services->load('Yiggle\\Hive\\Returns\\UserInterface\\Controller\\Admin\\', '../../src/Returns/UserInterface/Controller/Admin/');
    $services->load('Yiggle\\Hive\\Returns\\Infrastructure\\Sulu\\', '../../src/Returns/Infrastructure/Sulu/');
    // Sulu reads the choices through an expression in the form metadata, so the provider is public.
    $services->set(ReturnLabelValuesProvider::class)->public();
};
