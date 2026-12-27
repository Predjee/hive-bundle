<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\Block;

use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockSettings;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * Name, address, tax number and chamber of commerce number always show: the law asks for them.
 *
 * @internal
 */
#[AsInvoiceBlock(key: self::KEY)]
final readonly class SellerBlock implements InvoiceBlockInterface
{
    public const string KEY = 'hive.seller';

    private const string SHOW_IBAN = 'showIban';

    private const string SHOW_EMAIL = 'showEmail';

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.invoice_layout.block.seller.label';
    }

    #[\Override]
    public function allowedZones(): array
    {
        return [InvoiceZone::HeaderLeft, InvoiceZone::HeaderRight, InvoiceZone::Footer];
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
        $settings = new InvoiceBlockSettings();
        $settings->switch(self::SHOW_IBAN, 'yiggle_hive.commerce.invoice_layout.block.seller.show_iban');
        $settings->switch(self::SHOW_EMAIL, 'yiggle_hive.commerce.invoice_layout.block.seller.show_email');

        return $settings;
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/invoicing/blocks/seller.html.twig';
    }

    #[\Override]
    public function context(InvoiceView $invoice, array $settings): array
    {
        return [
            'showIban' => ($settings[self::SHOW_IBAN] ?? true) === true,
            'showEmail' => ($settings[self::SHOW_EMAIL] ?? true) === true,
        ];
    }

    /**
     * Seven lines in a header column, five in the footer's three columns.
     */
    #[\Override]
    public function estimatedHeight(InvoiceZone $zone, array $settings): int
    {
        return $zone === InvoiceZone::Footer ? 22 : 32;
    }
}
