<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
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
}
