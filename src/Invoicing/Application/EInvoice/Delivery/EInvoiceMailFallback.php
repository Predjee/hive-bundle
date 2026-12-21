<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;

/**
 * Saves a delivery after the network had its say. When no network took an e-invoice the mail that links it went
 * without, a mail with the e-invoice follows; the sent-mail log sends it once.
 *
 * @internal
 */
final readonly class EInvoiceMailFallback
{
    public function __construct(
        private EInvoiceDeliveryRepositoryInterface $deliveries,
        private InvoiceRepositoryInterface $invoices,
        private MessageBusInterface $bus,
        private LoggerInterface $logger,
    ) {
    }

    public function save(EInvoiceDelivery $delivery): void
    {
        $owed = $delivery->fallBackToMail();
        $this->deliveries->save($delivery);
        if ($owed) {
            $this->follow($delivery);
        }
    }

    private function follow(EInvoiceDelivery $delivery): void
    {
        $submission = $this->invoices->find($delivery->invoiceId())?->getOrder()?->getSubmission();
        if ($submission === null || $delivery->id() === null) {
            return;
        }
        try {
            $this->bus->dispatch(new SendStatusMail($submission->getUuid(), InvoiceMailType::EInvoiceByMail->value, (string) $delivery->id()));
        } catch (ExceptionInterface $failure) {
            $this->logger->error('The e-invoice of {invoice} could not be mailed: {reason}', [
                'invoice' => $delivery->invoiceId(),
                'reason' => $failure->getMessage(),
            ]);
        }
    }
}
