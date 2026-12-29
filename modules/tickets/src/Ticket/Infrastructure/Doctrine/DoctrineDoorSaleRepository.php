<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\DoorSaleRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineDoorSaleRepository implements DoorSaleRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?DoorSale
    {
        return $this->em->find(DoorSale::class, $id);
    }

    #[\Override]
    public function ofOccasion(Occasion $occasion, ?\DateTimeImmutable $since = null): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('sale')
            ->from(DoorSale::class, 'sale')
            ->where('sale.occasion = :occasion')
            ->orderBy('sale.soldAt', 'DESC')
            ->addOrderBy('sale.id', 'DESC')
            ->setParameter('occasion', $occasion);
        if ($since !== null) {
            $query->andWhere('sale.soldAt >= :since')->setParameter('since', $since);
        }

        /** @var list<DoorSale> */
        return $query->getQuery()->getResult();
    }

    #[\Override]
    public function add(DoorSale $sale): void
    {
        $this->em->persist($sale);
    }
}
