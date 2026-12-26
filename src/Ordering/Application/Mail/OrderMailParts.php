<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Mail;

use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;

/**
 * Tells the organisation that money came in twice or too late.
 *
 * @internal
 */
final readonly class OrderMailParts implements MailPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Warning->value => '@YiggleHive/ordering/mail/_extra_payment',
        ];
    }
}
