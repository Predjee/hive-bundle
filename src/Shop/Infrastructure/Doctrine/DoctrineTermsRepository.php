<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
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
        $terms = [];
        foreach ([...$this->findBy([
            'productId' => $productId,
        ]), ...array_values($this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions())] as $row) {
            if ($row instanceof Terms && $row->getProductId() === $productId) {
                $terms[$row->getItemId()] = $row;
            }
        }

        return $terms;
    }

    #[\Override]
    public function add(Terms $terms): void
    {
        $this->getEntityManager()->persist($terms);
    }
}
