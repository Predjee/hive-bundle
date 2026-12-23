<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Routing\RouterInterface;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class CatalogSwitchedOffFunctionalTest extends FunctionalTestCase
{
    private const string NAMESPACE = 'Yiggle\Hive\Catalog\\';

    public function testNoCatalogRouteExists(): void
    {
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        foreach ($router->getRouteCollection() as $name => $route) {
            self::assertStringNotContainsString('catalog', $name . ' ' . $route->getPath());
            self::assertStringStartsNotWith(self::NAMESPACE, (string) $route->getDefault('_controller'));
        }

        self::assertFalse(self::getContainer()->getParameter('yiggle_hive.catalog.enabled'));
    }

    public function testNoCatalogServiceOrSetupCheckIsCompiled(): void
    {
        $container = self::getContainer()->get('service_container');
        self::assertInstanceOf(Container::class, $container);

        self::assertSame([], array_values(array_filter(
            $container->getServiceIds(),
            static fn (string $id): bool => str_starts_with($id, self::NAMESPACE),
        )));
    }
}
