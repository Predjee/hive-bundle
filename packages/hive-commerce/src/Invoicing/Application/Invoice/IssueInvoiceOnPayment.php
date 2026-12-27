<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Event\OrderCancelledEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;

/**
 * The payment is already stored, so a failure here is logged and never undoes it.
 *
 * @internal
 */
final readonly class IssueInvoiceOnPayment
{
    public function __construct(
        private InvoiceIssuer $issuer,
        private LoggerInterface $logger,
    ) {
    }

    #[AsEventListener]
    public function onPaid(OrderPaidEvent $event): void
    {
        try {
            $this->issuer->invoice($event->order);
        } catch (\Throwable $exception) {
            $this->logger->critical('The invoice of order {order} could not be issued.', [
                'order' => $event->order->getId(),
                'exception' => $exception,
            ]);
        }
    }

    #[AsEventListener]
    public function onRefunded(OrderRefundedEvent $event): void
    {
        try {
            $this->issuer->creditNote($event->order, $event->refundKey, $event->refund);
        } catch (\Throwable $exception) {
            $this->logger->critical('The credit note of order {order} could not be issued.', [
                'order' => $event->order->getId(),
                'exception' => $exception,
            ]);
        }
    }

    /**
     * An invoice that asked for money nobody owes any more is corrected in full.
     */
    #[AsEventListener]
    public function onCancelled(OrderCancelledEvent $event): void
    {
        try {
            $this->issuer->creditNote($event->order, InvoiceIssuer::CANCELLATION_KEY);
        } catch (\Throwable $exception) {
            $this->logger->critical('The credit note of cancelled order {order} could not be issued.', [
                'order' => $event->order->getId(),
                'exception' => $exception,
            ]);
        }
    }
}
