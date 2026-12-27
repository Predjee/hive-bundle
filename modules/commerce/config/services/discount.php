<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountFormAccess;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeCheck;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;

/*
 * Discount context: discount codes and series.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /**
     * @var array{
     *     enable_sulu: bool,
     *     commerce: array{enabled: bool, discount_codes: array{max_codes_per_run: int}},
     *     spam_protection: array{interval: int, max_discount_attempts: int},
     * } $config
     */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.commerce.discount_codes.max_codes_per_run', $config['commerce']['discount_codes']['max_codes_per_run']);
    ModuleRoutes::add($builder, admin: [\dirname(__DIR__, 2) . '/src/Discount/UserInterface/Controller/Admin/']);

    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Yiggle\\Hive\\Discount\\', '../../src/Discount/')
        ->exclude([
            __DIR__ . '/../../src/Discount/Application/Admin/Message/',
            __DIR__ . '/../../src/Discount/Application/Admin/MessageHandler/',
            __DIR__ . '/../../src/Discount/Domain/',
            __DIR__ . '/../../src/Discount/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Discount/UserInterface/Controller/Admin/',
        ]);
    $services->load('Yiggle\\Hive\\Discount\\Domain\\Repository\\', '../../src/Discount/Domain/Repository/');

    $services->set(DiscountCodeCheck::LIMITER, RateLimiterFactory::class)
        ->args([
            RateLimitPolicy::of(DiscountCodeCheck::LIMITER, $config['spam_protection']['max_discount_attempts'], $config['spam_protection']['interval']),
            service(RateLimitPolicy::STORAGE),
            service('lock.factory'),
        ]);

    if (! $config['enable_sulu']) {
        return;
    }

    $services->load('Yiggle\\Hive\\Discount\\Infrastructure\\Sulu\\', '../../src/Discount/Infrastructure/Sulu/');
    $services->load('Yiggle\\Hive\\Discount\\UserInterface\\Controller\\Admin\\', '../../src/Discount/UserInterface/Controller/Admin/');
    // Admin writes are messages on Sulu's bus, which only exists with Sulu.
    $services->load(
        'Yiggle\\Hive\\Discount\\Application\\Admin\\MessageHandler\\',
        '../../src/Discount/Application/Admin/MessageHandler/'
    );

    $services->set(DiscountFormAccess::class);
};
