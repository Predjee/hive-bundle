<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * @extends ServiceEntityRepository<DeliveryMethod>
 *
 * @internal
 */
final class DoctrineDeliveryMethodRepository extends ServiceEntityRepository implements DeliveryMethodRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryMethod::class);
    }

    #[\Override]
    public function get(string $id): ?DeliveryMethod
    {
        return $this->find($id);
    }

    #[\Override]
    public function all(): array
    {
        return array_values($this->findBy([], [
            'position' => 'ASC',
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function add(DeliveryMethod $method): void
    {
        $this->getEntityManager()->persist($method);
    }

    #[\Override]
    public function remove(DeliveryMethod $method): void
    {
        $this->getEntityManager()->remove($method);
    }
}
