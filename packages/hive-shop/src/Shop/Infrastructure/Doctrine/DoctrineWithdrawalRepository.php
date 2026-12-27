<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Withdrawal>
 *
 * @internal
 */
final class DoctrineWithdrawalRepository extends ServiceEntityRepository implements WithdrawalRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Withdrawal::class);
    }

    #[\Override]
    public function ofOrder(string $orderSubmissionUuid): array
    {
        /** @var list<Withdrawal> */
        return $this->createQueryBuilder('w')
            ->join('w.order', 'o')
            ->join('w.submission', 'submission')
            ->addSelect('submission')
            ->where('o.submission = :uuid')
            ->setParameter('uuid', $orderSubmissionUuid)
            ->orderBy('submission.createdAt')
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function of(string $submissionUuid): ?Withdrawal
    {
        return $this->findOneBy([
            'submission' => $submissionUuid,
        ]);
    }

    #[\Override]
    public function orderWithReference(string $reference): ?OrderInterface
    {
        /** @var OrderInterface|null */
        return $this->getEntityManager()->createQueryBuilder()
            ->select('o', 'submission')
            ->from(OrderInterface::class, 'o')
            ->join('o.submission', 'submission')
            ->where('submission.reference = :reference')
            ->setParameter('reference', $reference)
            ->getQuery()
            ->getOneOrNullResult();
    }

    #[\Override]
    public function openAmong(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }
        /** @var list<string> $open */
        $open = $this->createQueryBuilder('w')
            ->select('DISTINCT IDENTITY(w.order)')
            ->join('w.order', 'o')
            ->where('w.order IN (:orders)')
            ->andWhere('w.settledAt IS NULL')
            ->andWhere('o.lifecycle.state NOT IN (:ended)')
            ->setParameter('ended', array_map(static fn (OrderState $state): string => $state->value, Withdrawal::ENDED))
            ->setParameter('orders', $orderIds)
            ->getQuery()
            ->getSingleColumnResult();

        return $open;
    }

    #[\Override]
    public function record(Withdrawal $withdrawal): void
    {
        $this->getEntityManager()->persist($withdrawal);
        $this->getEntityManager()->flush();
    }
}
