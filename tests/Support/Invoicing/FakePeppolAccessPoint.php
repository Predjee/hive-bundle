<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolAccessPointInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolDocumentType;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;

/**
 * Knows the participants it is given and keeps the last document sent.
 */
final class FakePeppolAccessPoint implements PeppolAccessPointInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    public ?string $sent = null;

    public ?EInvoiceDeliveryFailed $lookupFailure = null;

    public ?EInvoiceDeliveryFailed $sendFailure = null;

    public EInvoiceDeliveryStatus $status = EInvoiceDeliveryStatus::Sent;

    /**
     * @param list<string> $registered
     */
    public function __construct(
        public array $registered = [],
    ) {
    }

    #[\Override]
    public function receives(EInvoiceIdentifier $participant, PeppolDocumentType $type): bool
    {
        $this->asked[] = $participant->toString();
        if ($this->lookupFailure !== null) {
            throw $this->lookupFailure;
        }

        return \in_array($participant->toString(), $this->registered, true);
    }

    #[\Override]
    public function send(string $ubl, EInvoiceIdentifier $recipient, string $idempotencyKey): EInvoiceReceipt
    {
        if ($this->sendFailure !== null) {
            throw $this->sendFailure;
        }
        $this->sent = $ubl;

        return new EInvoiceReceipt('msg-' . $idempotencyKey);
    }

    #[\Override]
    public function status(string $messageId): EInvoiceDeliveryStatus
    {
        return $this->status;
    }

    #[\Override]
    public function webhook(string $body, array $headers): ?EInvoiceStatusUpdate
    {
        $event = json_decode($body, true);

        return ($headers['x-test-signature'] ?? null) === 'valid' && \is_array($event) && \is_string($event['id'] ?? null) && \is_string($event['status'] ?? null)
            ? new EInvoiceStatusUpdate($event['id'], EInvoiceDeliveryStatus::from($event['status']))
            : null;
    }

    #[\Override]
    public function setupProblems(): array
    {
        return [];
    }
}
