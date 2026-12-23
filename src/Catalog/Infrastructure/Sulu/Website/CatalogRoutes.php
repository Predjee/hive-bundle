<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Route\Domain\Model\Route;
use Sulu\Route\Domain\Repository\RouteRepositoryInterface;

/**
 * One Sulu route per item and locale, its address free of other items' addresses: a taken one gets `-2`, `-3`...
 *
 * @internal
 */
final readonly class CatalogRoutes
{
    public function __construct(
        private RouteRepositoryInterface $routes,
    ) {
    }

    /**
     * A null address removes the item's route in that locale.
     */
    public function set(string $resourceKey, string $resourceId, string $locale, ?string $address): void
    {
        $route = $this->routes->findOneBy([
            'resourceKey' => $resourceKey,
            'resourceId' => $resourceId,
            'locale' => $locale,
        ]);
        if ($address === null) {
            if ($route !== null) {
                $this->routes->remove($route);
            }

            return;
        }
        $address = $this->free($resourceKey, $resourceId, $locale, $address);
        if ($route === null) {
            $this->routes->add(new Route($resourceKey, $resourceId, $locale, $address));

            return;
        }
        $route->setSlug($address);
    }

    public function removeAll(string $resourceKey, string $resourceId): void
    {
        foreach ($this->routes->findBy([
            'resourceKey' => $resourceKey,
            'resourceId' => $resourceId,
        ]) as $route) {
            $this->routes->remove($route);
        }
    }

    public function addressOf(string $resourceKey, string $resourceId, string $locale): ?string
    {
        return $this->routes->findOneBy([
            'resourceKey' => $resourceKey,
            'resourceId' => $resourceId,
            'locale' => $locale,
        ])?->getSlug();
    }

    private function free(string $resourceKey, string $resourceId, string $locale, string $address): string
    {
        $candidate = $address;
        for ($number = 2; $this->routes->existBy([
            'slug' => $candidate,
            'locale' => $locale,
            'excludeResource' => [
                'resourceKey' => $resourceKey,
                'resourceId' => $resourceId,
            ],
        ]); ++$number) {
            $candidate = $address . '-' . $number;
        }

        return $candidate;
    }
}
