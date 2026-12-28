<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Yiggle\Hive\Warehouse\Domain\Model\GoodsMove;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\Model\PlacedGoods;
use Yiggle\Hive\Warehouse\Domain\MoveKind;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;

/**
 * Units change in the database itself; what is read is always read again.
 *
 * @internal
 */
final readonly class DoctrineGoodsRepository implements GoodsRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function unitsAt(Place $place, string $itemId): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT units FROM hive_warehouse_goods WHERE place_id = ? AND item_id = ?', [$place->getId(), $itemId]);
    }

    #[\Override]
    public function exclusively(array $places, \Closure $do): mixed
    {
        // Everybody in the same order, so nobody waits for somebody who waits for them.
        $ids = array_unique(array_map(static fn (Place $place): string => $place->getId(), $places));
        sort($ids);

        return $this->em->wrapInTransaction(function () use ($ids, $do): mixed {
            foreach ($ids as $id) {
                $this->em->createQuery('SELECT place.id FROM ' . Place::class . ' place WHERE place.id = :id')
                    ->setParameter('id', $id)
                    ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                    ->getArrayResult();
            }

            return $do();
        });
    }

    #[\Override]
    public function change(Place $place, string $itemId, int $units): bool
    {
        if ($units === 0) {
            // MySQL reports a row that stays the same as a row that is not there.
            return true;
        }
        $connection = $this->em->getConnection();
        if ($connection->executeStatement('UPDATE hive_warehouse_goods SET units = units + ? WHERE place_id = ? AND item_id = ? AND units + ? >= 0', [$units, $place->getId(), $itemId, $units]) > 0) {
            return true;
        }
        if ($units < 0) {
            return false;
        }
        $connection->executeStatement('INSERT INTO hive_warehouse_goods (place_id, item_id, units) VALUES (?, ?, ?)', [$place->getId(), $itemId, $units]);

        return true;
    }

    #[\Override]
    public function take(Place $place, string $itemId, int $most): int
    {
        // A locking read: inside a longer transaction another one shows what was there when that began.
        $there = $this->em->createQuery('SELECT goods.units FROM ' . PlacedGoods::class . ' goods WHERE goods.place = :place AND goods.itemId = :item')
            ->setParameter('place', $place->getId())
            ->setParameter('item', $itemId)
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getSingleColumnResult()[0] ?? 0;
        $taken = max(0, min($most, (int) $there));

        return $taken > 0 && $this->change($place, $itemId, -$taken) ? $taken : 0;
    }

    #[\Override]
    public function on(array $placeIds): array
    {
        return $placeIds === [] ? [] : $this->read('goods.place IN (:ids)', $placeIds);
    }

    #[\Override]
    public function of(array $itemIds): array
    {
        return $itemIds === [] ? [] : $this->read('goods.itemId IN (:ids)', $itemIds);
    }

    #[\Override]
    public function log(GoodsMove $move): void
    {
        $this->em->persist($move);
    }

    #[\Override]
    public function movesOf(string $itemId, int $limit): array
    {
        return $this->em->getRepository(GoodsMove::class)->findBy([
            'itemId' => $itemId,
        ], [
            'movedAt' => 'DESC',
            'id' => 'DESC',
        ], $limit);
    }

    #[\Override]
    public function sentFor(string $orderId): array
    {
        $this->em->flush();
        $left = [];
        foreach ($this->em->getRepository(GoodsMove::class)->findBy([
            'orderId' => $orderId,
        ], [
            'movedAt' => 'DESC',
            'id' => 'DESC',
        ]) as $move) {
            $key = $move->getItemId() . '|' . ($move->getFrom() ?? $move->getTo());
            $left[$key] = ($left[$key] ?? 0) + ($move->getKind() === MoveKind::Sent ? $move->getUnits() : -$move->getUnits());
        }
        $sent = [];
        foreach (array_filter($left, static fn (int $units): bool => $units > 0) as $key => $units) {
            [$itemId, $code] = explode('|', (string) $key, 2);
            $sent[] = new GoodsMove(MoveKind::Sent, $itemId, $units, $code);
        }

        return $sent;
    }

    /**
     * @param literal-string $where
     * @param list<string>   $ids
     *
     * @return list<PlacedGoods>
     */
    private function read(string $where, array $ids): array
    {
        /** @var list<PlacedGoods> $goods */
        $goods = $this->em->createQuery('SELECT goods, place FROM ' . PlacedGoods::class . ' goods JOIN goods.place place WHERE goods.units > 0 AND ' . $where . ' ORDER BY place.isReserve, place.sortKey')
            ->setParameter('ids', $ids)
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();

        return $goods;
    }
}
