<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Peppol;

use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\AsEInvoiceChannel;
use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\EInvoiceChannelInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\PeppolBisUblWriter;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceRoute;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;

/**
 * Looks the buyer up under every address it may be known by and sends Peppol BIS UBL to the first that receives the
 * document, through the configured access point.
 *
 * @internal
 */
#[AsEInvoiceChannel(alias: self::ALIAS)]
final readonly class PeppolChannel implements EInvoiceChannelInterface
{
    public const string ALIAS = 'peppol';

    public function __construct(
        private PeppolAccessPoints $accessPoints,
        private PeppolBisUblWriter $writer,
    ) {
    }

    #[\Override]
    public function reach(EInvoiceDocument $document): ?EInvoiceRoute
    {
        $accessPoint = $this->accessPoints->current();
        if ($accessPoint === null) {
            return null;
        }
        $type = $document->header->isCreditNote() ? PeppolDocumentType::CreditNote : PeppolDocumentType::Invoice;
        foreach ($document->buyer->addressCandidates() as $candidate) {
            if ($accessPoint->receives($candidate, $type)) {
                return new EInvoiceRoute(self::ALIAS, $candidate);
            }
        }

        return null;
    }

    #[\Override]
    public function send(EInvoiceDocument $document, EInvoiceRoute $route, string $idempotencyKey): EInvoiceReceipt
    {
        $accessPoint = $this->accessPoints->current() ?? throw EInvoiceDeliveryFailed::permanently('Peppol was turned off before the e-invoice went out.');

        return $accessPoint->send($this->writer->write($document->to($route->recipient)), $route->recipient, $idempotencyKey);
    }

    #[\Override]
    public function status(string $messageId): EInvoiceDeliveryStatus
    {
        return ($this->accessPoints->current() ?? throw EInvoiceDeliveryFailed::temporarily('Peppol is off.'))->status($messageId);
    }

    /**
     * Null when the request is not the access point's.
     *
     * @param array<string, string> $headers lower-case names
     */
    public function webhook(string $body, array $headers): ?EInvoiceStatusUpdate
    {
        return $this->accessPoints->current()?->webhook($body, $headers);
    }
}
