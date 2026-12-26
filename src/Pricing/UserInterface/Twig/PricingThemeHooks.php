<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys of the receipt and of the overview of an order.
 *
 * @internal
 */
final readonly class PricingThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'receipt_vat' => 'hive-receipt-vat',
        'receipt' => 'hive-receipt',
        'receipt_title' => 'hive-receipt-title',
        'receipt_empty' => 'hive-receipt-empty',
        'receipt_group' => 'hive-receipt-group',
        'receipt_group_title' => 'hive-receipt-group-title',
        'receipt_item_title' => 'hive-receipt-group-item-title',
        'receipt_lines' => 'hive-receipt-lines',
        'receipt_line' => 'hive-receipt-line',
        'receipt_line_description' => 'hive-receipt-line-description',
        'receipt_total' => 'hive-receipt-total',
        'receipt_total_value' => 'hive-receipt-total-value',
        'receipt_tax_included' => 'hive-receipt-tax-included',
        'order_summary' => 'hive-order-summary',
        'order_summary_notices' => 'hive-order-summary-notices',
        'order_summary_notice' => 'hive-order-summary-notice',
        'order_summary_notice_blocking' => 'hive-order-summary-notice hive-order-summary-notice-blocking',
        'order_summary_discount' => 'hive-order-summary-discount',
        'order_summary_note' => 'hive-order-summary-note',
        'receipt_mobile' => 'hive-receipt-mobile',
        'receipt_mobile_summary' => 'hive-mobile-header',
        'receipt_mobile_body' => 'hive-mobile-body',
        'receipt_review' => 'hive-receipt-review',
        'page_amount' => 'hive-page-amount',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
