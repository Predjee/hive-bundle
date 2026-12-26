<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Mail;

use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;

/**
 * The invoice or credit note, and how to pay it.
 *
 * @internal
 */
final readonly class InvoiceMailParts implements MailPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Action->value => '@YiggleHive/invoicing/mail/_invoice',
        ];
    }
}
