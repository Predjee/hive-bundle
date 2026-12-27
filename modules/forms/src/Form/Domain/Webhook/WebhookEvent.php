<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Webhook;

/**
 * @api
 */
enum WebhookEvent: string
{
    /**
     * A submission was stored, before any payment.
     */
    case Created = 'submission.created';

    /**
     * The payment succeeded, or the form was completed without payment.
     */
    case Completed = 'submission.completed';

    /**
     * An editor cancelled the registration. Money is not refunded by it; a refund sends its own event.
     */
    case Cancelled = 'submission.cancelled';

    /**
     * Once per refund. Only with Commerce.
     */
    case Refunded = 'submission.refunded';

    /**
     * Once per amount an editor records as received for an order paid by transfer. Only with Commerce.
     */
    case PaymentReceived = 'submission.payment_received';

    /**
     * Once per invoice, the day after its due date when money is still open. Only with Commerce.
     */
    case InvoiceOverdue = 'submission.invoice_overdue';

    /**
     * Each time an editor sends the goods, gets them ready, hands them over or puts that back. Only with the shop.
     */
    case FulfilmentChanged = 'submission.fulfilment_changed';

    /**
     * Once per withdrawal, on the order it is about. Only with the shop.
     */
    case Withdrawn = 'submission.withdrawn';

    /**
     * Each time a return is announced, arrives, is settled or is called off, on the order it is about. Only with returns.
     */
    case Returned = 'submission.returned';
}
