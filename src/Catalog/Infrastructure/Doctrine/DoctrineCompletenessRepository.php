<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\CompletenessRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Completeness>
 *
 * @internal
 */
final class DoctrineCompletenessRepository extends ServiceEntityRepository implements CompletenessRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Completeness::class);
    }

    #[\Override]
    public function of(Product $product): array
    {
        /** @var list<Completeness> */
        return $this->findBy([
            'product' => $product->getId(),
        ]);
    }

    #[\Override]
    public function add(Completeness $completeness): void
    {
        $this->getEntityManager()->persist($completeness);
    }
}
