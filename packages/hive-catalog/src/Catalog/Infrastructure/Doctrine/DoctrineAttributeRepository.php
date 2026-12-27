<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Attribute>
 *
 * @internal
 */
final class DoctrineAttributeRepository extends ServiceEntityRepository implements AttributeRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Attribute::class);
    }

    #[\Override]
    public function get(string $id): ?Attribute
    {
        return $this->find($id);
    }

    #[\Override]
    public function getByCode(string $code): ?Attribute
    {
        return $this->findOneBy([
            'code' => $code,
        ]);
    }

    #[\Override]
    public function all(): array
    {
        /** @var list<Attribute> */
        return $this->createQueryBuilder('entity')
            ->leftJoin('entity.labels', 'label')
            ->addSelect('label')
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function add(Attribute $entity): void
    {
        $this->getEntityManager()->persist($entity);
    }

    #[\Override]
    public function remove(Attribute $entity): void
    {
        $this->getEntityManager()->remove($entity);
    }
}
