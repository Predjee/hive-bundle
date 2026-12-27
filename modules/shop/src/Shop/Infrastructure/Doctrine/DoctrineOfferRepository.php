<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\Model\Sale;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Shop\Domain\Repository\OfferRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineOfferRepository implements OfferRepositoryInterface
{
    private const int BATCH = 500;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function productIds(): array
    {
        $ids = [];
        foreach ([Price::class, Sale::class, Terms::class] as $class) {
            $ids = [...$ids, ...$this->em->createQuery(\sprintf('SELECT DISTINCT kept.productId FROM %s kept', $class))->getSingleColumnResult()];
        }

        return array_values(array_unique(array_filter($ids, is_string(...))));
    }

    #[\Override]
    public function removeOf(array $productIds): void
    {
        foreach (array_chunk($productIds, self::BATCH) as $batch) {
            foreach ([Price::class, Sale::class, Terms::class] as $class) {
                $this->em->createQuery(\sprintf('DELETE FROM %s kept WHERE kept.productId IN (:products)', $class))->setParameter('products', $batch)->execute();
            }
        }
    }
}
