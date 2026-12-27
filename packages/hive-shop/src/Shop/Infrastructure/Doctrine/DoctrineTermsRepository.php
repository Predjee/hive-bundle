<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Terms>
 *
 * @internal
 */
final class DoctrineTermsRepository extends ServiceEntityRepository implements TermsRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Terms::class);
    }

    #[\Override]
    public function ofProduct(string $productId): array
    {
        return $this->ofProducts([$productId]);
    }

    #[\Override]
    public function ofProducts(array $productIds): array
    {
        $terms = [];
        foreach ([...$this->findBy([
            'productId' => $productIds,
        ]), ...array_values($this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions())] as $row) {
            if ($row instanceof Terms && \in_array($row->getProductId(), $productIds, true)) {
                $terms[$row->getItemId()] = $row;
            }
        }

        return $terms;
    }

    #[\Override]
    public function taxCategories(): array
    {
        /** @var list<TaxCategory> $categories */
        $categories = $this->getEntityManager()
            ->createQuery('SELECT DISTINCT terms.taxCategory FROM ' . Terms::class . ' terms WHERE terms.taxCategory IS NOT NULL')
            ->getSingleColumnResult();

        return $categories;
    }

    #[\Override]
    public function sellsLater(): bool
    {
        return $this->getEntityManager()->createQuery('SELECT terms.itemId FROM ' . Terms::class . ' terms WHERE terms.laterDays IS NOT NULL')->setMaxResults(1)->getScalarResult() !== [];
    }

    #[\Override]
    public function add(Terms $terms): void
    {
        $this->getEntityManager()->persist($terms);
    }
}
