<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\PriceHistory;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Price>
 *
 * @internal
 */
final class DoctrinePriceRepository extends ServiceEntityRepository implements PriceRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Price::class);
    }

    #[\Override]
    public function history(string $productId, string $currency): PriceHistory
    {
        // Ids are made in order of time, which tells apart two prices of the same second.
        $prices = $this->findBy([
            'productId' => $productId,
            'currency' => $currency,
        ], [
            'startsAt' => 'ASC',
            'id' => 'ASC',
        ]);

        // Added but not saved yet: a refused product saves nothing, so a price waits for the rest of the form.
        $added = array_filter(
            $this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions(),
            static fn (object $entity): bool => $entity instanceof Price && $entity->getProductId() === $productId && $entity->getCurrency() === $currency,
        );

        return new PriceHistory($productId, [...$prices, ...array_values(array_filter($added, static fn (object $entity): bool => $entity instanceof Price))]);
    }

    #[\Override]
    public function add(Price $price): void
    {
        $this->getEntityManager()->persist($price);
    }
}
