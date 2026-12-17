<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

/**
 * @api
 */
enum InvoiceMode: string
{
    case Off = 'off';

    /**
     * Once the money is in: the invoice is a receipt with nothing left to pay.
     */
    case OnPayment = 'on_payment';

    /**
     * An order paid outside the site gets its invoice when it is placed, as the request to pay; an order paid online
     * still gets it on payment, so a failed payment never leaves an invoice behind.
     */
    case OnPlacement = 'on_placement';

    public function sendsInvoices(): bool
    {
        return $this !== self::Off;
    }
}
