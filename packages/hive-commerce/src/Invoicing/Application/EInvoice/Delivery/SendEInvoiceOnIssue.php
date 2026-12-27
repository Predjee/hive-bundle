<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\Event\CreditNoteIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceIssuedEvent;

/**
 * A business buyer's invoice and credit note go out as e-invoices. The route is looked up here, so the mail that
 * links the document knows whether to carry it; the send goes through the queue. Without an async transport the send
 * runs here, where a bus may hand its failure on unwrapped; it must not undo the issue, and the scheduled
 * reconciliation tries it again.
 *
 * @internal
 */
final readonly class SendEInvoiceOnIssue
{
    public function __construct(
        private EInvoiceDeliverer $deliverer,
        private MessageBusInterface $bus,
        private LoggerInterface $logger,
    ) {
    }

    #[AsEventListener(event: InvoiceIssuedEvent::class)]
    #[AsEventListener(event: CreditNoteIssuedEvent::class)]
    public function __invoke(InvoiceIssuedEvent|CreditNoteIssuedEvent $event): void
    {
        if (! $event->invoice->getCustomer()['business'] || ! $this->deliverer->route($event->invoice)) {
            return;
        }

        try {
            $this->bus->dispatch(new SendEInvoice($event->invoice->getId()));
        } catch (ExceptionInterface|EInvoiceDeliveryFailed $failure) {
            $this->logger->warning('E-invoice of {number} did not go out yet: {reason}', [
                'number' => $event->invoice->getNumber(),
                'reason' => $failure->getMessage(),
            ]);
        }
    }
}
