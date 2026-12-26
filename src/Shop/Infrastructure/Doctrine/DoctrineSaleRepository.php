<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\Sale;
use Yiggle\Hive\Shop\Domain\Repository\SaleRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Sale>
 *
 * @internal
 */
final class DoctrineSaleRepository extends ServiceEntityRepository implements SaleRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Sale::class);
    }

    #[\Override]
    public function ofProducts(array $productIds, string $currency): array
    {
        $unitOfWork = $this->getEntityManager()->getUnitOfWork();
        $stored = array_filter($this->findBy([
            'productId' => $productIds,
            'currency' => $currency,
        ], [
            'startsAt' => 'ASC',
            'id' => 'ASC',
        ]), static fn (Sale $sale): bool => ! $unitOfWork->isScheduledForDelete($sale));
        $byProduct = array_fill_keys($productIds, []);
        foreach ([...$stored, ...array_values($unitOfWork->getScheduledEntityInsertions())] as $sale) {
            if ($sale instanceof Sale && $sale->getCurrency() === $currency && isset($byProduct[$sale->getProductId()])) {
                $byProduct[$sale->getProductId()][] = $sale;
            }
        }

        return $byProduct;
    }

    #[\Override]
    public function turned(\DateTimeImmutable $now): array
    {
        /** @var list<Sale> $sales */
        $sales = $this->getEntityManager()->createQuery(
            'SELECT sale FROM ' . Sale::class . ' sale
            WHERE (sale.startsAt <= :now AND (sale.shownAt IS NULL OR sale.shownAt < sale.startsAt))
            OR (sale.endsAt <= :now AND (sale.shownAt IS NULL OR sale.shownAt < sale.endsAt))',
        )->setParameter('now', $now)->getResult();

        return $sales;
    }

    #[\Override]
    public function show(array $sales, \DateTimeImmutable $at): void
    {
        foreach ($sales as $sale) {
            $sale->shown($at);
        }
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function add(Sale $sale): void
    {
        $this->getEntityManager()->persist($sale);
    }

    #[\Override]
    public function remove(Sale $sale): void
    {
        $this->getEntityManager()->remove($sale);
    }
}
