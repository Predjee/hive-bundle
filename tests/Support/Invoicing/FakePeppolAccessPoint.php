<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolAccessPointInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolDocumentType;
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

    /**
     * @param list<string> $registered
     */
    public function __construct(
        private readonly array $registered,
    ) {
    }

    #[\Override]
    public function receives(EInvoiceIdentifier $participant, PeppolDocumentType $type): bool
    {
        $this->asked[] = $participant->toString();

        return \in_array($participant->toString(), $this->registered, true);
    }

    #[\Override]
    public function send(string $ubl, EInvoiceIdentifier $recipient, string $idempotencyKey): EInvoiceReceipt
    {
        $this->sent = $ubl;

        return new EInvoiceReceipt('msg-1');
    }

    #[\Override]
    public function status(string $messageId): EInvoiceDeliveryStatus
    {
        return EInvoiceDeliveryStatus::Sent;
    }

    #[\Override]
    public function webhook(string $body, array $headers): ?EInvoiceStatusUpdate
    {
        return null;
    }

    #[\Override]
    public function setupProblems(): array
    {
        return [];
    }
}
