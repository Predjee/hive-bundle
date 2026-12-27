<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\Block;

use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockSettings;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * The bank account as it stood on the invoice, never the one in today's shop settings.
 *
 * @internal
 */
#[AsInvoiceBlock(key: self::KEY)]
final readonly class PaymentDetailsBlock implements InvoiceBlockInterface
{
    public const string KEY = 'hive.payment_details';

    private const string TEXT = 'text';

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.invoice_layout.block.payment_details.label';
    }

    #[\Override]
    public function allowedZones(): array
    {
        return [InvoiceZone::Notes, InvoiceZone::Footer];
    }

    #[\Override]
    public function isRequired(): bool
    {
        return false;
    }

    #[\Override]
    public function unavailableReason(): ?string
    {
        return null;
    }

    #[\Override]
    public function settings(): InvoiceBlockSettings
    {
        $settings = new InvoiceBlockSettings();
        $settings->textArea(self::TEXT, 'yiggle_hive.commerce.invoice_layout.block.payment_details.text');

        return $settings;
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/invoicing/blocks/payment_details.html.twig';
    }

    #[\Override]
    public function context(InvoiceView $invoice, array $settings): array
    {
        return [
            'text' => $invoice->text($settings[self::TEXT] ?? null),
        ];
    }

    #[\Override]
    public function estimatedHeight(InvoiceZone $zone, array $settings): int
    {
        return 15;
    }
}
