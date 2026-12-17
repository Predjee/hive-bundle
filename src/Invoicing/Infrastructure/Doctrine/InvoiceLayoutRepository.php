<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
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
    public function versionsOf(InvoiceLayout $layout): array
    {
        return array_values($this->getEntityManager()->getRepository(InvoiceLayoutVersion::class)->findBy([
            'layout' => $layout,
        ], [
            'number' => 'DESC',
        ]));
    }

    #[\Override]
    public function findVersion(InvoiceLayout $layout, string $id): ?InvoiceLayoutVersion
    {
        return $this->getEntityManager()->getRepository(InvoiceLayoutVersion::class)->findOneBy([
            'layout' => $layout,
            'id' => $id,
        ]);
    }

    #[\Override]
    public function add(InvoiceLayout $layout): void
    {
        $this->getEntityManager()->persist($layout);
    }
}
