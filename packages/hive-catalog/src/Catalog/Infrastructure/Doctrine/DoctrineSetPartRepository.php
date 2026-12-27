<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\SetPart;
use Yiggle\Hive\Catalog\Domain\Repository\SetPartRepositoryInterface;

/**
 * @extends ServiceEntityRepository<SetPart>
 *
 * @internal
 */
final class DoctrineSetPartRepository extends ServiceEntityRepository implements SetPartRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SetPart::class);
    }

    #[\Override]
    public function ofSets(array $itemIds): array
    {
        if ($itemIds === []) {
            return [];
        }
        /** @var list<array{setId: string, partId: string, units: int}> $rows */
        $rows = $this->getEntityManager()
            ->createQuery('SELECT part.setId, part.partId, part.units FROM ' . SetPart::class . ' part WHERE part.setId IN (:ids) ORDER BY part.position ASC')
            ->setParameter('ids', $itemIds)
            ->getArrayResult();
        $parts = [];
        foreach ($rows as $row) {
            $parts[$row['setId']][$row['partId']] = $row['units'];
        }

        return $parts;
    }

    #[\Override]
    public function setsWith(array $partIds): array
    {
        if ($partIds === []) {
            return [];
        }
        /** @var list<array{setId: string, productId: string}> $rows */
        $rows = $this->getEntityManager()
            ->createQuery('SELECT DISTINCT part.setId, IDENTITY(part.product) AS productId FROM ' . SetPart::class . ' part WHERE part.partId IN (:ids)')
            ->setParameter('ids', $partIds)
            ->getArrayResult();

        return array_column($rows, 'productId', 'setId');
    }

    #[\Override]
    public function replace(string $setId, Product $product, array $parts): void
    {
        $em = $this->getEntityManager();
        $kept = [];
        foreach ($this->findBy([
            'setId' => $setId,
        ]) as $part) {
            isset($parts[$part->getPartId()]) ? $kept[$part->getPartId()] = $part : $em->remove($part);
        }
        $position = 0;
        foreach ($parts as $partId => $units) {
            isset($kept[$partId]) ? $kept[$partId]->place($units, $position) : $em->persist(new SetPart($setId, (string) $partId, $product, $units, $position));
            ++$position;
        }
    }
}
