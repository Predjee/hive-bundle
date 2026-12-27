<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * @extends ServiceEntityRepository<AttributeGroup>
 *
 * @internal
 */
final class DoctrineAttributeGroupRepository extends ServiceEntityRepository implements AttributeGroupRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AttributeGroup::class);
    }

    #[\Override]
    public function get(string $id): ?AttributeGroup
    {
        return $this->find($id);
    }

    #[\Override]
    public function getByCode(string $code): ?AttributeGroup
    {
        return $this->findOneBy([
            'code' => $code,
        ]);
    }

    #[\Override]
    public function all(): array
    {
        /** @var list<AttributeGroup> */
        return $this->createQueryBuilder('entity')
            ->leftJoin('entity.labels', 'label')
            ->addSelect('label')
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function add(AttributeGroup $entity): void
    {
        $this->getEntityManager()->persist($entity);
    }

    #[\Override]
    public function remove(AttributeGroup $entity): void
    {
        $this->getEntityManager()->remove($entity);
    }
}
