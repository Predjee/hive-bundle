<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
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
        private EntityManagerInterface $entityManager,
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
        $this->forgetOldAddress($resourceKey, $resourceId, $locale, $address);
        if ($route === null) {
            $this->routes->add(new Route($resourceKey, $resourceId, $locale, $address));

            return;
        }
        $route->setSlug($address);
    }

    /**
     * An item that gets an address back it had before no longer redirects from it to itself.
     */
    private function forgetOldAddress(string $resourceKey, string $resourceId, string $locale, string $address): void
    {
        foreach ($this->routes->findBy([
            'resourceKey' => Route::HISTORY_RESOURCE_KEY,
            'resourceId' => $resourceKey . '::' . $resourceId,
            'locale' => $locale,
            'slug' => $address,
        ]) as $history) {
            $this->routes->remove($history);
        }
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

    /**
     * @param list<string> $resourceIds
     *
     * @return array<string, string> by resource id
     */
    public function addressesOf(string $resourceKey, array $resourceIds, string $locale): array
    {
        $rows = $resourceIds === [] ? [] : $this->entityManager->createQueryBuilder()
            ->select('route.resourceId AS id', 'route.slug AS slug')
            ->from(Route::class, 'route')
            ->where('route.resourceKey = :key')
            ->andWhere('route.locale = :locale')
            ->andWhere('route.resourceId IN (:ids)')
            ->setParameter('key', $resourceKey)
            ->setParameter('locale', $locale)
            ->setParameter('ids', $resourceIds, ArrayParameterType::STRING)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'slug', 'id');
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
