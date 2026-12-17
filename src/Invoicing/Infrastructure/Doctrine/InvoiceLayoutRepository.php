<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<InvoiceLayout>
 */
final class InvoiceLayoutRepository extends ServiceEntityRepository implements InvoiceLayoutRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InvoiceLayout::class);
    }

    #[\Override]
    public function findDefault(): ?InvoiceLayout
    {
        // UUID v7 ids sort by creation time.
        return $this->findOneBy([], [
            'id' => 'ASC',
        ]);
    }

    #[\Override]
    public function add(InvoiceLayout $layout): void
    {
        $this->getEntityManager()->persist($layout);
    }
}
