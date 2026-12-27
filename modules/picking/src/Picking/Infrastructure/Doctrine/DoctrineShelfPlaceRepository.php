<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Picking\Domain\Model\ShelfPlace;
use Yiggle\Hive\Picking\Domain\Repository\ShelfPlaceRepositoryInterface;

/**
 * @extends ServiceEntityRepository<ShelfPlace>
 *
 * @internal
 */
final class DoctrineShelfPlaceRepository extends ServiceEntityRepository implements ShelfPlaceRepositoryInterface, ShelfPlacesInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShelfPlace::class);
    }

    #[\Override]
    public function of(array $itemIds): array
    {
        $places = [];
        foreach ($itemIds === [] ? [] : $this->findBy([
            'itemId' => $itemIds,
        ]) as $place) {
            $places[$place->getItemId()] = $place->getPlace();
        }

        return $places;
    }

    #[\Override]
    public function put(string $productId, string $itemId, string $place): void
    {
        $known = $this->find($itemId);
        if ($place === '') {
            $known === null || $this->getEntityManager()->remove($known);
        } elseif ($known === null) {
            $this->getEntityManager()->persist(new ShelfPlace($itemId, $productId, $place));
        } else {
            $known->moveTo($place);
        }
    }

    #[\Override]
    public function productIds(): array
    {
        /** @var list<string> $ids */
        $ids = $this->getEntityManager()->createQuery('SELECT DISTINCT place.productId FROM ' . ShelfPlace::class . ' place')->getSingleColumnResult();

        return $ids;
    }

    #[\Override]
    public function removeOf(array $productIds): void
    {
        if ($productIds !== []) {
            $this->getEntityManager()->createQuery('DELETE FROM ' . ShelfPlace::class . ' place WHERE place.productId IN (:products)')
                ->setParameter('products', $productIds)
                ->execute();
        }
    }
}
