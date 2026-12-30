<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\AbstractQuery;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAnswerSourceInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Submission>
 *
 * @internal
 */
final class SubmissionRepository extends ServiceEntityRepository implements SubmissionRepositoryInterface, SubmissionAnswerSourceInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Submission::class);
    }

    public function save(SubmissionInterface $submission, bool $flush = true): void
    {
        if (! $submission instanceof Submission) {
            throw new \InvalidArgumentException(sprintf('Expected a %s, got %s.', Submission::class, $submission::class));
        }

        $this->getEntityManager()->persist($submission);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(SubmissionInterface $submission): void
    {
        $this->getEntityManager()->remove($submission);
    }

    public function findByUuid(string $uuid): ?SubmissionInterface
    {
        return $this->find($uuid);
    }

    public function findByUuids(array $uuids): array
    {
        return array_column(array_map(static fn (SubmissionInterface $one): array => [$one->getUuid(), $one], $this->findBy([
            'uuid' => $uuids,
        ])), 1, 0);
    }

    public function iterateByFormUuid(string $formUuid): iterable
    {
        return $this->createQueryBuilder('s')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->setParameter('formUuid', $formUuid)
            ->orderBy('s.createdAt', 'ASC')
            ->getQuery()
            ->toIterable();
    }

    public function findCompletedBetween(string $formUuid, \DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        /** @var list<SubmissionInterface> */
        return $this->createQueryBuilder('s')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->andWhere('s.progress.completedAt >= :from')
            ->andWhere('s.progress.completedAt < :until')
            ->setParameter('formUuid', $formUuid)
            ->setParameter('from', $from, Types::DATETIME_IMMUTABLE)
            ->setParameter('until', $until, Types::DATETIME_IMMUTABLE)
            ->orderBy('s.progress.completedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @internal port of the field usage in the admin, not part of the repository's public API
     */
    public function iterateAnswersByFormUuid(string $formUuid): iterable
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.answers.data AS data')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->setParameter('formUuid', $formUuid)
            ->getQuery()
            ->toIterable([], AbstractQuery::HYDRATE_ARRAY);

        foreach ($rows as $row) {
            yield $row['data'];
        }
    }

    /**
     * @internal port of the results in the admin, not part of the repository's public API
     */
    public function iterateSentAnswers(string $formUuid, ?\DateTimeImmutable $from): iterable
    {
        $qb = $this->createQueryBuilder('s')
            ->select('s.answers.data AS data')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->andWhere('s.progress.status IN (:sent)')
            ->setParameter('formUuid', $formUuid)
            ->setParameter('sent', [SubmissionStatus::Submitted->value, SubmissionStatus::Completed->value])
            ->orderBy('s.createdAt', 'DESC');
        if ($from !== null) {
            $qb->andWhere('s.createdAt >= :from')->setParameter('from', $from);
        }

        foreach ($qb->getQuery()->toIterable([], AbstractQuery::HYDRATE_ARRAY) as $row) {
            yield $row['data'];
        }
    }

    /**
     * @return iterable<SubmissionInterface>
     */
    public function iterateCreatedBefore(\DateTimeImmutable $before, ?string $formUuid = null): iterable
    {
        $qb = $this->createQueryBuilder('s')
            ->andWhere('s.createdAt < :before')
            ->setParameter('before', $before)
            ->orderBy('s.createdAt', 'ASC');
        if ($formUuid !== null) {
            $qb->andWhere('IDENTITY(s.form) = :formUuid')->setParameter('formUuid', $formUuid);
        }

        return $qb->getQuery()->toIterable();
    }
}
