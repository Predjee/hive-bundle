<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;

/**
 * @extends ServiceEntityRepository<EInvoiceDelivery>
 *
 * @internal
 */
final class EInvoiceDeliveryRepository extends ServiceEntityRepository implements EInvoiceDeliveryRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EInvoiceDelivery::class);
    }

    #[\Override]
    public function byId(int $id): ?EInvoiceDelivery
    {
        return $this->find($id);
    }

    #[\Override]
    public function forInvoice(string $invoiceId): ?EInvoiceDelivery
    {
        return $this->findOneBy([
            'invoiceId' => $invoiceId,
        ]);
    }

    #[\Override]
    public function byMessage(string $channel, string $messageId): ?EInvoiceDelivery
    {
        return $this->findOneBy([
            'channel' => $channel,
            'messageId' => $messageId,
        ]);
    }

    #[\Override]
    public function statusesOf(array $invoiceIds): array
    {
        if ($invoiceIds === []) {
            return [];
        }
        $statuses = [];
        foreach ($this->findBy([
            'invoiceId' => $invoiceIds,
        ]) as $delivery) {
            $statuses[$delivery->invoiceId()] = $delivery->status();
        }

        return $statuses;
    }

    #[\Override]
    public function unsettledSince(\DateTimeImmutable $before, int $limit): array
    {
        /** @var list<EInvoiceDelivery> */
        return $this->createQueryBuilder('delivery')
            ->where('delivery.status IN (:unsettled)')
            ->andWhere('delivery.updatedAt < :before')
            ->setParameter('unsettled', [EInvoiceDeliveryStatus::Queued->value, EInvoiceDeliveryStatus::Sent->value])
            ->setParameter('before', $before)
            ->orderBy('delivery.updatedAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function countFailed(): int
    {
        return $this->count([
            'status' => EInvoiceDeliveryStatus::Failed,
        ]);
    }

    #[\Override]
    public function save(EInvoiceDelivery $delivery): void
    {
        $this->getEntityManager()->persist($delivery);
        $this->getEntityManager()->flush();
    }
}
