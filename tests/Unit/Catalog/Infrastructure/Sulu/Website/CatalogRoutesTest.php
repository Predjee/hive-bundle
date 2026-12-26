<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu\Website;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sulu\Route\Domain\Model\Route;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\CatalogRoutes;
use Yiggle\Hive\Tests\Support\Catalog\InMemoryRouteRepository;

final class CatalogRoutesTest extends TestCase
{
    public function testATakenAddressGetsANumber(): void
    {
        $repository = new InMemoryRouteRepository();
        $routes = new CatalogRoutes($repository, self::createStub(EntityManagerInterface::class));

        $routes->set('products', 'a', 'en', '/products/sunset');
        $routes->set('products', 'b', 'en', '/products/sunset');
        $routes->set('products', 'b', 'nl', '/products/sunset');

        self::assertSame(['/products/sunset', '/products/sunset-2', '/products/sunset'], array_map(static fn (Route $route): string => $route->getSlug(), $repository->routes));
    }

    public function testAChangedNameMovesItsRouteAndNoNameRemovesIt(): void
    {
        $repository = new InMemoryRouteRepository();
        $routes = new CatalogRoutes($repository, self::createStub(EntityManagerInterface::class));
        $routes->set('products', 'a', 'en', '/products/sunset');

        $routes->set('products', 'a', 'en', '/products/sunrise');
        self::assertSame('/products/sunrise', $routes->addressOf('products', 'a', 'en'));

        $routes->set('products', 'a', 'en', null);
        self::assertSame([], $repository->routes);
    }
}
