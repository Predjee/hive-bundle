<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactMerge;
use Yiggle\Hive\Crm\Domain\Repository\ContactMergeRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineContactMergeRepository implements ContactMergeRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function of(string $contactId): ?ContactMerge
    {
        return $this->em->find(ContactMerge::class, $contactId);
    }

    #[\Override]
    public function mergedInto(array $contactIds): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('merge.contactId')
            ->from(ContactMerge::class, 'merge')
            ->andWhere('merge.intoId IN (:contacts)')
            ->setParameter('contacts', $contactIds)
            ->orderBy('merge.contactId', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'contactId');
    }

    #[\Override]
    public function all(): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('merge.contactId', 'merge.intoId')
            ->from(ContactMerge::class, 'merge')
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'intoId', 'contactId');
    }

    #[\Override]
    public function add(ContactMerge $merge): void
    {
        $this->em->persist($merge);
    }

    #[\Override]
    public function remove(ContactMerge $merge): void
    {
        $this->em->remove($merge);
    }
}
