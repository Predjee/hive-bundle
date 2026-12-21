<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Peppol;

use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;

/**
 * A certified Peppol access point's API. Tag it with `#[AsPeppolAccessPoint]` and name its alias in
 * `yiggle_hive.commerce.invoices.peppol.access_point`. It looks receivers up, sends Peppol BIS UBL as written, and
 * tells how far a document got.
 *
 * @api
 */
interface PeppolAccessPointInterface
{
    /**
     * Asked while the invoice is issued, before the mail that links it goes out: answer within a few seconds.
     *
     * @throws EInvoiceDeliveryFailed temporarily when the lookup itself failed
     */
    public function receives(EInvoiceIdentifier $participant, PeppolDocumentType $type): bool;

    /**
     * Sending twice with the same key sends once.
     *
     * @throws EInvoiceDeliveryFailed
     */
    public function send(string $ubl, EInvoiceIdentifier $recipient, string $idempotencyKey): EInvoiceReceipt;

    /**
     * @throws EInvoiceDeliveryFailed temporarily when the access point could not be asked
     */
    public function status(string $messageId): EInvoiceDeliveryStatus;

    /**
     * Null when the request does not come from the access point, or says nothing about a sent document.
     *
     * @param array<string, string> $headers lower-case names
     */
    public function webhook(string $body, array $headers): ?EInvoiceStatusUpdate;

    /**
     * What keeps the access point from sending, in technical words; empty when it is ready.
     *
     * @return list<string>
     */
    public function setupProblems(): array;
}
