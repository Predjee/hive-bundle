<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Fulfilment>
 *
 * @internal
 */
final class DoctrineFulfilmentRepository extends ServiceEntityRepository implements FulfilmentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fulfilment::class);
    }

    #[\Override]
    public function ofOrder(string $orderId): ?Fulfilment
    {
        return $this->find($orderId);
    }

    #[\Override]
    public function ofSubmission(string $submissionUuid): ?Fulfilment
    {
        return $this->findOneBy([
            'submissionUuid' => $submissionUuid,
        ]);
    }

    #[\Override]
    public function ofSubmissions(array $submissionUuids): array
    {
        $fulfilments = [];
        foreach ($this->findBy([
            'submissionUuid' => $submissionUuids,
        ]) as $fulfilment) {
            $fulfilments[$fulfilment->getSubmissionUuid()] = $fulfilment;
        }

        return $fulfilments;
    }

    #[\Override]
    public function save(Fulfilment $fulfilment): void
    {
        $this->getEntityManager()->persist($fulfilment);
        $this->getEntityManager()->flush();
    }
}
