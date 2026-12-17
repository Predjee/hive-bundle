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

    #[\Override]
    public function key(): string
    {
        return $this->value;
    }

    /**
     * The daily reminder run decides when it goes out, not the time since the submission.
     */
    #[\Override]
    public function isDelayed(): bool
    {
        return false;
    }
}
