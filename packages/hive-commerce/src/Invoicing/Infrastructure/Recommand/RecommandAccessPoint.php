<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Recommand;

use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\AsPeppolAccessPoint;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolAccessPointInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolDocumentType;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;

/**
 * Recommand's REST API: the UBL goes as written, the lookup asks its SMP, and its webhooks are signed with the secret
 * the webhook was registered with.
 *
 * @internal
 */
#[AsPeppolAccessPoint(alias: self::ALIAS)]
final readonly class RecommandAccessPoint implements PeppolAccessPointInterface
{
    public const string ALIAS = 'recommand';

    private const string DELIVERY_STATUS_CHANGED = 'document.delivery_status_changed';

    public function __construct(
        private RecommandClient $client,
        private RecommandSettings $settings,
    ) {
    }

    #[\Override]
    public function receives(EInvoiceIdentifier $participant, PeppolDocumentType $type): bool
    {
        $result = $this->client->post('/api/v1/verify', [
            'peppolAddress' => $participant->toString(),
        ], timeout: RecommandClient::LOOKUP_TIMEOUT_SECONDS);
        if (($result['isValid'] ?? false) !== true) {
            return false;
        }
        $documents = \is_array($result['supportedDocuments'] ?? null) ? $result['supportedDocuments'] : [];

        return array_any($documents, static fn (mixed $document): bool => \is_array($document)
            && \is_string($document['docTypeId'] ?? null)
            && str_contains($document['docTypeId'], $type->identifier()));
    }

    #[\Override]
    public function send(string $ubl, EInvoiceIdentifier $recipient, string $idempotencyKey): EInvoiceReceipt
    {
        $result = $this->client->post('/api/v1/' . rawurlencode($this->settings->companyId) . '/send', [
            'documentType' => 'xml',
            'document' => $ubl,
            'recipient' => $recipient->toString(),
        ], $idempotencyKey);
        $id = $result['id'] ?? null;
        if (! \is_string($id) || ($result['sentOverPeppol'] ?? false) !== true) {
            throw EInvoiceDeliveryFailed::permanently('Recommand did not hand the e-invoice to the Peppol network.');
        }

        return new EInvoiceReceipt($id, self::statusOf($result['deliveryStatus'] ?? null));
    }

    #[\Override]
    public function status(string $messageId): EInvoiceDeliveryStatus
    {
        $document = $this->client->get('/api/v1/documents/' . rawurlencode($messageId))['document'] ?? null;

        return self::statusOf(\is_array($document) ? ($document['deliveryStatus'] ?? null) : null);
    }

    #[\Override]
    public function webhook(string $body, array $headers): ?EInvoiceStatusUpdate
    {
        if (! $this->settings->signs($body, $headers['x-signature'] ?? '')) {
            return null;
        }
        $event = json_decode($body, true);
        if (! \is_array($event) || ($event['eventType'] ?? null) !== self::DELIVERY_STATUS_CHANGED || ($event['channel'] ?? null) !== 'peppol' || ! \is_string($event['documentId'] ?? null)) {
            return null;
        }
        $failure = \is_array($event['failure'] ?? null) ? $event['failure'] : [];
        $status = ($failure['category'] ?? null) === 'recipient_not_found' ? EInvoiceDeliveryStatus::NotReached : self::statusOf($event['status'] ?? null);

        return new EInvoiceStatusUpdate($event['documentId'], $status, \is_string($failure['message'] ?? null) ? $failure['message'] : null);
    }

    #[\Override]
    public function setupProblems(): array
    {
        $missing = $this->settings->missing();
        if ($missing !== []) {
            return [\sprintf('Set %s under yiggle_hive.commerce.invoices.peppol.recommand.', implode(', ', $missing))];
        }

        try {
            $company = $this->client->get('/api/v1/companies/' . rawurlencode($this->settings->companyId))['company'] ?? null;
        } catch (EInvoiceDeliveryFailed $failure) {
            return ['Recommand could not be asked: ' . $failure->getMessage()];
        }

        return match (true) {
            ! \is_array($company) => ['Recommand has no company ' . $this->settings->companyId . ' in the team of this API key; create it in the Recommand dashboard.'],
            ($company['isVerified'] ?? true) === false => ['The Recommand company is not verified; a team that requires verification refuses to send until it is.'],
            default => [],
        };
    }

    private static function statusOf(mixed $status): EInvoiceDeliveryStatus
    {
        return match ($status) {
            'delivered' => EInvoiceDeliveryStatus::Delivered,
            'failed' => EInvoiceDeliveryStatus::Failed,
            default => EInvoiceDeliveryStatus::Sent,
        };
    }
}
