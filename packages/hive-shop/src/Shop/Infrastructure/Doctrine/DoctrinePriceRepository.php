<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\PriceHistory;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\SaleRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Price>
 *
 * @internal
 */
final class DoctrinePriceRepository extends ServiceEntityRepository implements PriceRepositoryInterface
{
    public function __construct(
        ManagerRegistry $registry,
        #[Autowire(param: 'yiggle_hive.shop.lowest_price_days')]
        private readonly int $lowestPriceDays,
        private readonly SaleRepositoryInterface $sales,
    ) {
        parent::__construct($registry, Price::class);
    }

    #[\Override]
    public function history(string $productId, string $currency): PriceHistory
    {
        return $this->histories([$productId], $currency)[$productId];
    }

    #[\Override]
    public function histories(array $productIds, string $currency): array
    {
        // Ids are made in order of time, which tells apart two prices of the same second.
        $prices = $this->findBy([
            'productId' => $productIds,
            'currency' => $currency,
        ], [
            'startsAt' => 'ASC',
            'id' => 'ASC',
        ]);
        // Added but not saved yet: a refused product saves nothing, so a price waits for the rest of the form.
        $added = array_filter($this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions(), static fn (object $entity): bool => $entity instanceof Price && $entity->getCurrency() === $currency);
        $byProduct = array_fill_keys($productIds, []);
        foreach ([...$prices, ...array_values($added)] as $price) {
            if ($price instanceof Price && isset($byProduct[$price->getProductId()])) {
                $byProduct[$price->getProductId()][] = $price;
            }
        }

        $sales = $this->sales->ofProducts($productIds, $currency);

        return array_combine($productIds, array_map(fn (string $productId): PriceHistory => new PriceHistory($productId, $byProduct[$productId], $this->lowestPriceDays, $sales[$productId]), $productIds));
    }

    #[\Override]
    public function hasAny(): bool
    {
        return $this->findOneBy([]) !== null;
    }

    #[\Override]
    public function add(Price $price): void
    {
        $this->getEntityManager()->persist($price);
    }
}
