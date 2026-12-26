<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\Promotion;
use Yiggle\Hive\Shop\Domain\Repository\PromotionRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Promotion>
 *
 * @internal
 */
final class DoctrinePromotionRepository extends ServiceEntityRepository implements PromotionRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Promotion::class);
    }

    #[\Override]
    public function get(string $id): ?Promotion
    {
        return $this->find($id);
    }

    #[\Override]
    public function all(): array
    {
        return array_values($this->findBy([], [
            'id' => 'DESC',
        ]));
    }

    #[\Override]
    public function on(\DateTimeImmutable $at): array
    {
        return array_values(array_filter($this->findBy([
            'active' => true,
        ], [
            'id' => 'ASC',
        ]), static fn (Promotion $promotion): bool => $promotion->isOn($at)));
    }

    #[\Override]
    public function add(Promotion $promotion): void
    {
        $this->getEntityManager()->persist($promotion);
    }

    #[\Override]
    public function remove(Promotion $promotion): void
    {
        $this->getEntityManager()->remove($promotion);
    }

    #[\Override]
    public function show(array $promotions, \DateTimeImmutable $at): void
    {
        foreach ($promotions as $promotion) {
            $promotion->shown($at);
        }
        $this->getEntityManager()->flush();
    }
}
