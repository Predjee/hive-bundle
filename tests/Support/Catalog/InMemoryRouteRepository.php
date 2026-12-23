<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Sulu\Route\Domain\Exception\RouteNotFoundException;
use Sulu\Route\Domain\Model\Route;
use Sulu\Route\Domain\Repository\RouteRepositoryInterface;

/**
 * Sulu's routes, filtered by the keys the catalogue uses.
 */
final class InMemoryRouteRepository implements RouteRepositoryInterface
{
    /**
     * @var list<Route>
     */
    public array $routes = [];

    #[\Override]
    public function add(Route $route): void
    {
        $this->routes[] = $route;
    }

    #[\Override]
    public function remove(Route $route): void
    {
        $this->routes = array_values(array_filter($this->routes, static fn (Route $one): bool => $one !== $route));
    }

    #[\Override]
    public function findOneBy(array $filters): ?Route
    {
        return $this->findBy($filters)[0] ?? null;
    }

    #[\Override]
    public function getOneBy(array $filters): Route
    {
        return $this->findOneBy($filters) ?? throw new RouteNotFoundException($filters);
    }

    #[\Override]
    public function findFirstBy(array $filters, array $sortBys = []): ?Route
    {
        return $this->findOneBy($filters);
    }

    #[\Override]
    public function existBy(array $filters): bool
    {
        return $this->findOneBy($filters) !== null;
    }

    /**
     * @return list<Route>
     */
    #[\Override]
    public function findBy(array $filters, array $sortBys = []): array
    {
        return array_values(array_filter($this->routes, static fn (Route $route): bool => (! isset($filters['resourceKey']) || $route->getResourceKey() === $filters['resourceKey'])
            && (! isset($filters['resourceId']) || $route->getResourceId() === $filters['resourceId'])
            && (! isset($filters['locale']) || $route->getLocale() === $filters['locale'])
            && (! isset($filters['slug']) || $route->getSlug() === $filters['slug'])
            && (! isset($filters['excludeResource']) || $route->getResourceKey() !== $filters['excludeResource']['resourceKey'] || $route->getResourceId() !== $filters['excludeResource']['resourceId'])));
    }
}
