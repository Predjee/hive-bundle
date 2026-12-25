<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Stock>
 *
 * @internal
 */
final class DoctrineStockRepository extends ServiceEntityRepository implements StockRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Stock::class);
    }

    /**
     * Read again when it is already loaded, as adding and taking change the row without the entity.
     */
    #[\Override]
    public function get(string $itemId): ?Stock
    {
        $stock = $this->find($itemId);
        if ($stock !== null && ! $this->getEntityManager()->getUnitOfWork()->isScheduledForInsert($stock)) {
            $this->getEntityManager()->refresh($stock);
        }

        return $stock;
    }

    #[\Override]
    public function onHand(string $itemId): ?int
    {
        $onHand = $this->getEntityManager()->getConnection()->fetchOne('SELECT on_hand FROM hive_catalog_stock WHERE item_id = ?', [$itemId]);

        return $onHand === false ? null : (int) $onHand;
    }

    #[\Override]
    public function ofProduct(string $productId): array
    {
        $rows = $this->getEntityManager()->getConnection()->fetchAllKeyValue('SELECT item_id, on_hand FROM hive_catalog_stock WHERE product_id = ?', [$productId]);

        return array_map(intval(...), array_combine(array_map(strval(...), array_keys($rows)), array_values($rows)));
    }

    #[\Override]
    public function onHandOf(array $itemIds): array
    {
        if ($itemIds === []) {
            return [];
        }
        $rows = $this->getEntityManager()->getConnection()->fetchAllKeyValue('SELECT item_id, on_hand FROM hive_catalog_stock WHERE item_id IN (?)', [$itemIds], [ArrayParameterType::STRING]);

        return array_map(intval(...), array_combine(array_map(strval(...), array_keys($rows)), array_values($rows)));
    }

    #[\Override]
    public function lowLevelsOf(array $itemIds): array
    {
        /** @var list<array{id: string, low: int}> $rows */
        $rows = $itemIds === [] ? [] : $this->createQueryBuilder('stock')
            ->select('stock.itemId AS id', 'type.lowStockAt AS low')
            ->join('stock.product', 'product')
            ->join('product.productType', 'type')
            ->where('stock.itemId IN (:items)')
            ->andWhere('type.lowStockAt IS NOT NULL')
            ->setParameter('items', $itemIds)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'low', 'id');
    }

    #[\Override]
    public function anyCounted(): bool
    {
        return $this->getEntityManager()->getConnection()->fetchOne('SELECT 1 FROM hive_catalog_stock LIMIT 1') !== false;
    }

    #[\Override]
    public function add(Stock $stock): void
    {
        $this->getEntityManager()->persist($stock);
    }

    #[\Override]
    public function remove(Stock $stock): void
    {
        $this->getEntityManager()->remove($stock);
    }

    #[\Override]
    public function exclusively(string $itemId, callable $operation): mixed
    {
        return $this->getEntityManager()->getConnection()->transactional(function () use ($itemId, $operation): mixed {
            // A locking read, so it sees what others committed after this transaction began.
            $rows = $this->createQueryBuilder('stock')
                ->select('stock.onHand')
                ->andWhere('stock.itemId = :item')
                ->setParameter('item', $itemId)
                ->getQuery()
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->getSingleColumnResult();

            return $operation($rows === [] ? null : (int) $rows[0]);
        });
    }

    /**
     * The update holds the row until the transaction ends, so the count read after it is this change's.
     */
    #[\Override]
    public function adjust(string $itemId, int $delta): ?array
    {
        return $this->getEntityManager()->getConnection()->transactional(static function (Connection $connection) use ($itemId, $delta): ?array {
            // MySQL counts only rows an update changed, so adding nothing would read as too few.
            $changed = $delta === 0 ? 1 : $connection->executeStatement('UPDATE hive_catalog_stock SET on_hand = on_hand + ? WHERE item_id = ? AND on_hand + ? >= 0', [$delta, $itemId, $delta]);
            $row = $connection->fetchAssociative('SELECT product_id, on_hand FROM hive_catalog_stock WHERE item_id = ?', [$itemId]);
            if ($row === false) {
                return null;
            }
            if ($changed === 0) {
                throw NotEnoughStock::of($itemId, -$delta);
            }
            $onHand = (int) $row['on_hand'];

            return [
                'productId' => (string) $row['product_id'],
                'previous' => $onHand - $delta,
                'onHand' => $onHand,
            ];
        });
    }
}
