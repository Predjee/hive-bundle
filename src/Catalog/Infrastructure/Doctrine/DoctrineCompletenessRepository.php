<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\CompletenessRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Completeness>
 *
 * @internal
 */
final class DoctrineCompletenessRepository extends ServiceEntityRepository implements CompletenessRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Completeness::class);
    }

    #[\Override]
    public function of(Product $product): array
    {
        /** @var list<Completeness> $stored */
        $stored = $this->findBy([
            'product' => $product->getId(),
        ]);
        // Rows recorded earlier in this unit of work are not in the database yet; a product saved twice before a flush,
        // once per locale, must find them.
        $pending = array_filter(
            $this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions(),
            static fn (object $entity): bool => $entity instanceof Completeness && $entity->getProduct() === $product,
        );

        return array_values([...$stored, ...$pending]);
    }

    #[\Override]
    public function add(Completeness $completeness): void
    {
        $this->getEntityManager()->persist($completeness);
    }

    #[\Override]
    public function removeOf(Product $product): void
    {
        foreach ($this->of($product) as $row) {
            $this->getEntityManager()->remove($row);
        }
    }
}
