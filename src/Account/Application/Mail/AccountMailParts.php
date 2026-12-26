<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Mail;

use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;

/**
 * The way to what the customer has with us.
 *
 * @internal
 */
final readonly class AccountMailParts implements MailPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Link->value => '@YiggleHive/account/mail/_account',
        ];
    }
}
