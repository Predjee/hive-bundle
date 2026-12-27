<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Ordering\Application\OfflinePayment\UnpaidOfflineOrdersInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Repository\OrderStoreInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<Order>
 */
final class OrderRepository extends ServiceEntityRepository implements OrderStoreInterface, OrdersOfSubmissionsInterface, UnpaidOfflineOrdersInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    #[\Override]
    public function add(Order $order): void
    {
        $this->getEntityManager()->persist($order);
    }

    #[\Override]
    public function exclusively(Order $order, \Closure $change): mixed
    {
        $em = $this->getEntityManager();
        $connection = $em->getConnection();
        // Not wrapInTransaction(): that closes the entity manager on the refusals the change throws on purpose.
        $connection->beginTransaction();
        try {
            $em->refresh($order, LockMode::PESSIMISTIC_WRITE);
            $result = $change($order);
            $em->flush();
            $connection->commit();

            return $result;
        } catch (\Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }

    #[\Override]
    public function findBySubmission(SubmissionInterface $submission): ?OrderInterface
    {
        return $this->findOneBy([
            'submission' => $submission->getUuid(),
        ]);
    }

    #[\Override]
    public function ordersOf(array $submissionUuids): array
    {
        if ($submissionUuids === []) {
            return [];
        }

        $orders = $this->createQueryBuilder('o')
            ->addSelect('l')
            ->leftJoin('o.lines', 'l')
            ->andWhere('o.submission IN (:submissions)')
            ->setParameter('submissions', $submissionUuids)
            ->getQuery()
            ->getResult();

        $bySubmission = [];
        foreach ($orders as $order) {
            $bySubmission[$order->getSubmission()->getUuid()] = $order;
        }

        return $bySubmission;
    }

    #[\Override]
    public function countByForm(string $formUuid): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->join('o.submission', 's')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->setParameter('formUuid', $formUuid)
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function unpaidSubmissionsOf(string $formUuid): array
    {
        $rows = $this->unpaidOffline()
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->setParameter('formUuid', $formUuid)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'submission');
    }

    #[\Override]
    public function unpaidAmong(array $submissionUuids): array
    {
        if ($submissionUuids === []) {
            return [];
        }
        $rows = $this->unpaidOffline()
            ->andWhere('o.submission IN (:submissions)')
            ->setParameter('submissions', $submissionUuids)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'submission');
    }

    private function unpaidOffline(): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->select('IDENTITY(o.submission) AS submission')
            ->join('o.submission', 's')
            ->andWhere('o.lifecycle.state = :placed')
            ->andWhere('o.paymentMethod = :offline')
            ->andWhere('s.progress.status = :completed')
            ->setParameter('placed', OrderState::Placed->value)
            ->setParameter('offline', OrderPaymentMethod::Offline->value)
            ->setParameter('completed', SubmissionStatus::Completed->value);
    }
}
