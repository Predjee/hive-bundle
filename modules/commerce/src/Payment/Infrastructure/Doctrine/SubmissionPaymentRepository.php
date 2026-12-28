<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Ordering\Application\Admin\Inbox\RefundedSubmissionsInterface;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Payment\Application\Admin\Inbox\ChargedBackSubmissionsInterface;
use Yiggle\Hive\Payment\Application\Export\LatestPaymentStatusesInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentLeftOpen;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\OneTransaction;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<SubmissionPayment>
 */
final class SubmissionPaymentRepository extends ServiceEntityRepository implements SubmissionPaymentStoreInterface, LatestPaymentStatusesInterface, RefundedSubmissionsInterface, ChargedBackSubmissionsInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SubmissionPayment::class);
    }

    #[\Override]
    public function add(SubmissionPayment $payment): void
    {
        $this->getEntityManager()->persist($payment);
    }

    #[\Override]
    public function save(SubmissionPayment $payment): void
    {
        $this->add($payment);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function paymentsOf(SubmissionInterface $submission): array
    {
        $stored = $this->createQueryBuilder('p')
            ->andWhere('p.submission = :submission')
            ->setParameter('submission', $submission->getUuid())
            ->orderBy('p.createdAt', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();

        // Attempts added in this request but not flushed yet are newer than everything stored.
        $pending = array_values(array_filter(
            $this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions(),
            static fn (object $entity): bool => $entity instanceof SubmissionPayment && $entity->getSubmission() === $submission,
        ));

        return [...$stored, ...$pending];
    }

    #[\Override]
    public function latestOf(SubmissionInterface $submission): ?SubmissionPaymentInterface
    {
        $payments = $this->paymentsOf($submission);

        return $payments === [] ? null : $payments[array_key_last($payments)];
    }

    #[\Override]
    public function latestStatusesOf(array $submissionUuids): array
    {
        if ($submissionUuids === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('p')
            ->select('IDENTITY(p.submission) AS submission', 'p.status AS status')
            ->andWhere('p.submission IN (:submissions)')
            ->setParameter('submissions', $submissionUuids)
            ->orderBy('p.createdAt', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $latest = [];
        foreach ($rows as $row) {
            $latest[$row['submission']] = $row['status'] instanceof PaymentStatus ? $row['status'] : PaymentStatus::from($row['status']);
        }

        return $latest;
    }

    #[\Override]
    public function refundedSubmissionsOf(string $formUuid): array
    {
        return $this->submissionsWithStatus($formUuid, PaymentStatus::Refunded);
    }

    #[\Override]
    public function chargedBackSubmissionsOf(string $formUuid): array
    {
        return $this->submissionsWithStatus($formUuid, PaymentStatus::ChargedBack);
    }

    /**
     * @param literal-string       $where
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{id: string, createdAt: \DateTimeImmutable, checkedAt: \DateTimeImmutable|null}>
     */
    private function left(string $where, array $parameters): array
    {
        $query = $this->createQueryBuilder('p')
            ->select('p.id, p.createdAt, p.checkedAt')
            ->andWhere($where)
            ->andWhere('p.createdAt < :before')
            ->orderBy('p.createdAt');
        foreach ($parameters as $name => $value) {
            $query->setParameter($name, $value);
        }
        /** @var list<array{id: string, createdAt: \DateTimeImmutable, checkedAt: \DateTimeImmutable|null}> $rows */
        $rows = $query->getQuery()->getArrayResult();

        return array_column($rows, null, 'id');
    }

    /**
     * @return list<string>
     */
    private function submissionsWithStatus(string $formUuid, PaymentStatus $status): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('DISTINCT IDENTITY(p.submission) AS submission')
            ->join('p.submission', 's')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->andWhere('p.status = :status')
            ->setParameter('formUuid', $formUuid)
            ->setParameter('status', $status->value)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'submission');
    }

    #[\Override]
    public function findByProviderReference(string $provider, string $providerReference): ?SubmissionPaymentInterface
    {
        return $this->findOneBy([
            'provider' => $provider,
            'providerReference' => $providerReference,
        ]);
    }

    #[\Override]
    public function exclusively(SubmissionInterface $submission, \Closure $do): mixed
    {
        $em = $this->getEntityManager();

        return OneTransaction::run($em, function () use ($em, $submission, $do): mixed {
            $em->refresh($submission, LockMode::PESSIMISTIC_WRITE);
            foreach ([SubmissionPayment::class, Order::class] as $class) {
                $em->createQuery('SELECT record FROM ' . $class . ' record WHERE record.submission = :submission')
                    ->setParameter('submission', $submission->getUuid())
                    ->setHint(Query::HINT_REFRESH, true)
                    ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                    ->getResult();
            }

            return $do();
        });
    }

    #[\Override]
    public function leftOpen(\DateTimeImmutable $createdAfter, \DateTimeImmutable $createdBefore): array
    {
        $unfinished = $this->left('p.followUp IS NOT NULL OR EXISTS (SELECT refund.id FROM ' . Refund::class . ' refund WHERE refund.payment = p AND refund.toldAt IS NULL AND refund.status <> :failed AND refund.requestedAt >= :after)', [
            'failed' => RefundStatus::Failed->value,
            'after' => $createdAfter,
            'before' => $createdBefore,
        ]);
        $open = $this->left('p.status IN (:open) AND p.providerReference IS NOT NULL AND p.createdAt >= :after', [
            'open' => [PaymentStatus::Open->value, PaymentStatus::Pending->value],
            'after' => $createdAfter,
            'before' => $createdBefore,
        ]);

        return array_values([
            ...array_map(static fn (array $row): PaymentLeftOpen => new PaymentLeftOpen($row['id'], $row['createdAt'], $row['checkedAt']), $open),
            ...array_map(static fn (array $row): PaymentLeftOpen => new PaymentLeftOpen($row['id'], null, $row['checkedAt']), $unfinished),
        ]);
    }

    #[\Override]
    public function checked(array $ids, \DateTimeImmutable $at): void
    {
        $this->createQueryBuilder('p')->update()->set('p.checkedAt', ':at')->andWhere('p.id IN (:ids)')
            ->setParameter('at', $at)
            ->setParameter('ids', $ids)
            ->getQuery()
            ->execute();
    }

    #[\Override]
    public function get(string $id): ?SubmissionPayment
    {
        return $this->find($id);
    }

    #[\Override]
    public function reread(SubmissionPayment $payment): void
    {
        $this->getEntityManager()->refresh($payment);
    }

    #[\Override]
    public function countOpen(\DateTimeImmutable $createdAfter, \DateTimeImmutable $createdBefore): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.status IN (:statuses)')
            ->andWhere('p.providerReference IS NOT NULL')
            ->andWhere('p.createdAt >= :after')
            ->andWhere('p.createdAt < :before')
            ->setParameter('statuses', [PaymentStatus::Open->value, PaymentStatus::Pending->value])
            ->setParameter('after', $createdAfter)
            ->setParameter('before', $createdBefore)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
