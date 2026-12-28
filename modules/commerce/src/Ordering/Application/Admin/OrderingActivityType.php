<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin;

/**
 * @internal
 */
enum OrderingActivityType: string
{
    case ShopSettingsModified = 'shop_settings_modified';
    case SubmissionRefunded = 'submission_refunded';
    case PaymentReceived = 'payment_received';
    case PaymentReceiptUndone = 'payment_receipt_undone';
    case PaymentDifferenceSettled = 'payment_difference_settled';
    case InvoiceCorrected = 'invoice_corrected';
    case OrderAddressChanged = 'order_address_changed';
    case OverpaymentPaidBack = 'overpayment_paid_back';
}
