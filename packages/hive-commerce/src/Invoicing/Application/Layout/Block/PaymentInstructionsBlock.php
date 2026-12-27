<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\Block;

use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockSettings;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * Required because an invoice that asks for money must say how much, by when, to which account and with which
 * reference; it renders nothing on an invoice that asks for nothing.
 *
 * @internal
 */
#[AsInvoiceBlock(key: self::KEY)]
final readonly class PaymentInstructionsBlock implements InvoiceBlockInterface
{
    public const string KEY = 'hive.payment_instructions';

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.invoice_layout.block.payment_instructions.label';
    }

    #[\Override]
    public function allowedZones(): array
    {
        return [InvoiceZone::Notes];
    }

    #[\Override]
    public function isRequired(): bool
    {
        return true;
    }

    #[\Override]
    public function unavailableReason(): ?string
    {
        return null;
    }

    #[\Override]
    public function settings(): InvoiceBlockSettings
    {
        return new InvoiceBlockSettings();
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/invoicing/blocks/payment_instructions.html.twig';
    }

    #[\Override]
    public function context(InvoiceView $invoice, array $settings): array
    {
        return [];
    }

    #[\Override]
    public function estimatedHeight(InvoiceZone $zone, array $settings): int
    {
        return 25;
    }
}
