<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Invoicing\Application\Invoice\OrdersOwedAnInvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;

/**
 * @internal
 */
final readonly class OrdersOwedAnInvoiceQuery implements OrdersOwedAnInvoiceInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function save(Order $order): void
    {
        $this->em->persist($order);
        $this->em->flush();
    }

    #[\Override]
    public function withoutInvoice(): array
    {
        /** @var list<Order> */
        return $this->owedWithoutInvoice()
            ->orderBy('o.lifecycle.paidAt', 'ASC')
            ->addOrderBy('o.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function countWithoutInvoice(): int
    {
        return (int) $this->owedWithoutInvoice()
            ->select('COUNT(o.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function owedWithoutInvoice(): QueryBuilder
    {
        return $this->em->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->andWhere('o.lifecycle.invoiceOwed = true')
            ->andWhere('o.lifecycle.state IN (:owing)')
            ->andWhere('NOT EXISTS (SELECT invoice.id FROM ' . Invoice::class . ' invoice WHERE invoice.order = o AND invoice.issueKey = :invoiceKey)')
            ->setParameter('owing', [OrderState::Placed->value, OrderState::Paid->value, OrderState::PartiallyRefunded->value, OrderState::Refunded->value])
            ->setParameter('invoiceKey', Invoice::INVOICE_KEY);
    }
}
