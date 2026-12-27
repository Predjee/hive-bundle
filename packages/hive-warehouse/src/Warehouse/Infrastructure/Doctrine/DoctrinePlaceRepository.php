<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\PlaceNotFound;
use Yiggle\Hive\Warehouse\Domain\Repository\PlaceRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrinePlaceRepository implements PlaceRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function get(string $id): Place
    {
        return $this->em->find(Place::class, $id) ?? throw PlaceNotFound::of($id);
    }

    #[\Override]
    public function withCode(string $code): ?Place
    {
        return $this->em->getRepository(Place::class)->findOneBy([
            'code' => Place::normalized($code),
        ]);
    }

    #[\Override]
    public function taken(array $codes): array
    {
        /** @var list<string> $taken */
        $taken = $this->em->createQuery('SELECT place.code FROM ' . Place::class . ' place WHERE place.code IN (:codes) ORDER BY place.sortKey')
            ->setParameter('codes', $codes)
            ->getSingleColumnResult();

        return $taken;
    }

    #[\Override]
    public function add(Place ...$places): void
    {
        array_walk($places, $this->em->persist(...));
        $this->em->flush();
    }

    #[\Override]
    public function remove(Place $place): void
    {
        $this->em->remove($place);
    }

    #[\Override]
    public function page(?string $code, int $page, int $limit): array
    {
        $query = $this->em->createQueryBuilder()->from(Place::class, 'place');
        if ($code !== null) {
            $query->where('place.code LIKE :code')
                ->setParameter('code', '%' . addcslashes(Place::normalized($code), '%_\\') . '%');
        }
        $count = (int) (clone $query)->select('COUNT(place.id)')->getQuery()->getSingleScalarResult();
        /** @var list<Place> $places */
        $places = $query->select('place')
            ->orderBy('place.sortKey')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [$places, $count];
    }
}
