<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @extends ServiceEntityRepository<ProductType>
 *
 * @internal
 */
final class DoctrineProductTypeRepository extends ServiceEntityRepository implements ProductTypeRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductType::class);
    }

    #[\Override]
    public function get(string $id): ?ProductType
    {
        return $this->find($id);
    }

    #[\Override]
    public function getByCode(string $code): ?ProductType
    {
        return $this->findOneBy([
            'code' => $code,
        ]);
    }

    #[\Override]
    public function all(): array
    {
        /** @var list<ProductType> */
        return $this->createQueryBuilder('entity')
            ->leftJoin('entity.labels', 'label')
            ->addSelect('label')
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function add(ProductType $entity): void
    {
        $this->getEntityManager()->persist($entity);
    }

    #[\Override]
    public function remove(ProductType $entity): void
    {
        $this->getEntityManager()->remove($entity);
    }
}
