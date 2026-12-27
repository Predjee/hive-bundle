<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Mail;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;

/**
 * @internal
 */
enum InvoiceMailType: string implements LifecycleMailTypeInterface
{
    case InvoiceReminder = 'invoice_reminder';

    /**
     * Carries the e-invoice that no network delivered and the earlier mail went without.
     */
    case EInvoiceByMail = 'einvoice_by_mail';

    #[\Override]
    public function key(): string
    {
        return $this->value;
    }

    /**
     * The daily reminder run and the end of a delivery decide when it goes out, not the time since the submission.
     */
    #[\Override]
    public function isDelayed(): bool
    {
        return false;
    }

    /**
     * Without it, a buyer the network did not reach would never get the e-invoice.
     */
    #[\Override]
    public function isAlwaysOn(): bool
    {
        return $this === self::EInvoiceByMail;
    }
}
