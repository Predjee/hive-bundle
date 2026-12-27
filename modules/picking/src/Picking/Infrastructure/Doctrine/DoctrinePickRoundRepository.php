<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Picking\Domain\Model\PickGoods;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Picking\Domain\PickRoundNotFound;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;

/**
 * @extends ServiceEntityRepository<PickRound>
 *
 * @internal
 */
final class DoctrinePickRoundRepository extends ServiceEntityRepository implements PickRoundRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PickRound::class);
    }

    #[\Override]
    public function add(PickRound $round): void
    {
        try {
            $this->getEntityManager()->persist($round);
            $this->getEntityManager()->flush();
        } catch (UniqueConstraintViolationException) {
            throw PickingRefused::taken();
        }
    }

    #[\Override]
    public function get(string $id): PickRound
    {
        return $this->find($id) ?? throw PickRoundNotFound::of($id);
    }

    #[\Override]
    public function change(string $id, \Closure $change): PickRound
    {
        $round = $this->get($id);
        try {
            RowLock::change($this->getEntityManager(), $round, $change);
        } catch (UniqueConstraintViolationException) {
            throw PickingRefused::taken();
        }

        return $round;
    }

    #[\Override]
    public function open(): array
    {
        /** @var list<PickRound> $rounds */
        $rounds = $this->getEntityManager()->createQuery('SELECT round, picked, goods FROM ' . PickRound::class . ' round JOIN round.orders picked LEFT JOIN picked.goods goods WHERE round.finishedAt IS NULL ORDER BY round.startedAt, picked.box, goods.position')->getResult();

        return array_values(array_filter($rounds, static fn (PickRound $round): bool => $round->orders() !== []));
    }

    #[\Override]
    public function cameUpShort(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }
        /** @var list<string> $short */
        $short = $this->getEntityManager()->createQuery('SELECT DISTINCT picked.orderId FROM ' . PickGoods::class . ' goods JOIN goods.order picked WHERE goods.short = true AND picked.openOrderId IS NULL AND picked.orderId IN (:orders)')
            ->setParameter('orders', $orderIds)
            ->getSingleColumnResult();

        return $short;
    }

    #[\Override]
    public function removeFinishedBefore(\DateTimeImmutable $moment): int
    {
        // The database takes the orders and goods along.
        return (int) $this->getEntityManager()->createQuery('DELETE FROM ' . PickRound::class . ' round WHERE round.finishedAt < :moment')
            ->setParameter('moment', $moment)
            ->execute();
    }
}
