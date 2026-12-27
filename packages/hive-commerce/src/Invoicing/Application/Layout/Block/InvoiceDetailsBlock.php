<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\Block;

use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockSettings;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * Number, date, the invoice a credit note corrects and the buyer's reference.
 *
 * @internal
 */
#[AsInvoiceBlock(key: self::KEY)]
final readonly class InvoiceDetailsBlock implements InvoiceBlockInterface
{
    public const string KEY = 'hive.invoice_details';

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.invoice_layout.block.invoice_details.label';
    }

    #[\Override]
    public function allowedZones(): array
    {
        return [InvoiceZone::Details, InvoiceZone::HeaderRight];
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
        return '@YiggleHive/invoicing/blocks/invoice_details.html.twig';
    }

    #[\Override]
    public function context(InvoiceView $invoice, array $settings): array
    {
        return [];
    }

    #[\Override]
    public function estimatedHeight(InvoiceZone $zone, array $settings): int
    {
        return 22;
    }
}
