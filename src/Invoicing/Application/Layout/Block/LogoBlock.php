<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\Block;

use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockSettings;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * Shows nothing while the layout has no logo.
 *
 * @internal
 */
#[AsInvoiceBlock(key: self::KEY)]
final readonly class LogoBlock implements InvoiceBlockInterface
{
    public const string KEY = 'hive.logo';

    private const string SIZE = 'size';

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.invoice_layout.block.logo.label';
    }

    #[\Override]
    public function allowedZones(): array
    {
        return [InvoiceZone::HeaderLeft, InvoiceZone::HeaderRight];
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
        $settings->singleSelect(self::SIZE, 'yiggle_hive.commerce.invoice_layout.block.logo.size')
            ->choices([
                'small' => 'yiggle_hive.commerce.invoice_layout.block.logo.size_small',
                'medium' => 'yiggle_hive.commerce.invoice_layout.block.logo.size_medium',
                'large' => 'yiggle_hive.commerce.invoice_layout.block.logo.size_large',
            ])
            ->defaultValue('medium');

        return $settings;
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/invoicing/blocks/logo.html.twig';
    }

    #[\Override]
    public function context(InvoiceView $invoice, array $settings): array
    {
        return [
            'size' => match ($settings[self::SIZE] ?? null) {
                'small', 'large' => $settings[self::SIZE],
                default => 'medium',
            },
        ];
    }

    #[\Override]
    public function estimatedHeight(InvoiceZone $zone, array $settings): int
    {
        return match ($settings[self::SIZE] ?? 'medium') {
            'small' => 12,
            'large' => 25,
            default => 18,
        };
    }
}
