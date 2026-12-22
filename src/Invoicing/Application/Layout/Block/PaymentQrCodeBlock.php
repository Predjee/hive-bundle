<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\Block;

use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockSettings;
use Yiggle\Hive\Invoicing\Application\Layout\QrCodeRendererInterface;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * A code a banking app scans to fill in the transfer; shows nothing outside euro to an IBAN in a SEPA country.
 *
 * @internal
 */
#[AsInvoiceBlock(key: self::KEY)]
final readonly class PaymentQrCodeBlock implements InvoiceBlockInterface
{
    public const string KEY = 'hive.payment_qr_code';

    public const string UNAVAILABLE = 'yiggle_hive.commerce.invoice_layout.block.payment_qr_code.unavailable';

    public function __construct(
        private QrCodeRendererInterface $qrCodes,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.invoice_layout.block.payment_qr_code.label';
    }

    #[\Override]
    public function allowedZones(): array
    {
        return [InvoiceZone::Notes];
    }

    #[\Override]
    public function isRequired(): bool
    {
        return false;
    }

    #[\Override]
    public function unavailableReason(): ?string
    {
        return $this->qrCodes->isAvailable() ? null : self::UNAVAILABLE;
    }

    #[\Override]
    public function settings(): InvoiceBlockSettings
    {
        return new InvoiceBlockSettings();
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/invoicing/blocks/payment_qr_code.html.twig';
    }

    #[\Override]
    public function context(InvoiceView $invoice, array $settings): array
    {
        $transferCode = $invoice->payment?->transferCode;

        return [
            'qrCode' => $transferCode === null ? null : $this->qrCodes->svgDataUri($transferCode),
        ];
    }

    #[\Override]
    public function estimatedHeight(InvoiceZone $zone, array $settings): int
    {
        return 32;
    }
}
