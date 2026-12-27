<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<CatalogJob>
 */
final class DoctrineCatalogJobRepository extends ServiceEntityRepository implements CatalogJobRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CatalogJob::class);
    }

    #[\Override]
    public function get(string $id): ?CatalogJob
    {
        return $this->find($id);
    }

    #[\Override]
    public function add(CatalogJob $job): void
    {
        $this->getEntityManager()->persist($job);
    }

    #[\Override]
    public function addItem(CatalogJobItem $item): void
    {
        $this->getEntityManager()->persist($item);
    }

    #[\Override]
    public function save(): void
    {
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function item(CatalogJob $job, int $position): ?CatalogJobItem
    {
        return $this->getEntityManager()->find(CatalogJobItem::class, [
            'job' => $job->getId(),
            'position' => $position,
        ]);
    }

    #[\Override]
    public function nextItems(CatalogJob $job, int $limit): array
    {
        /** @var list<CatalogJobItem> */
        return $this->getEntityManager()->createQueryBuilder()
            ->select('item')
            ->from(CatalogJobItem::class, 'item')
            ->where('item.job = :job')
            ->andWhere('item.position >= :position')
            ->orderBy('item.position')
            ->setParameter('job', $job->getId())
            ->setParameter('position', $job->getPosition())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function refusedItems(CatalogJob $job, int $limit): array
    {
        /** @var list<CatalogJobItem> */
        return $this->getEntityManager()->createQueryBuilder()
            ->select('item')
            ->from(CatalogJobItem::class, 'item')
            ->where('item.job = :job')
            ->andWhere('item.refusal IS NOT NULL')
            ->orderBy('item.position')
            ->setParameter('job', $job->getId())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
