<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Parcel>
 *
 * @internal
 */
final class DoctrineParcelRepository extends ServiceEntityRepository implements ParcelRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Parcel::class);
    }

    #[\Override]
    public function ofSubmission(string $submissionUuid): array
    {
        return $this->ofSubmissions([$submissionUuid])[$submissionUuid] ?? [];
    }

    #[\Override]
    public function ofSubmissions(array $submissionUuids): array
    {
        $parcels = [];
        foreach ($this->findBy([
            'submissionUuid' => $submissionUuids,
        ], [
            'sentAt' => 'ASC',
            'id' => 'ASC',
        ]) as $parcel) {
            $parcels[$parcel->getSubmissionUuid()][] = $parcel;
        }

        return $parcels;
    }

    #[\Override]
    public function add(Parcel $parcel): void
    {
        $this->getEntityManager()->persist($parcel);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function remove(Parcel $parcel): void
    {
        $this->getEntityManager()->remove($parcel);
        $this->getEntityManager()->flush();
    }
}
