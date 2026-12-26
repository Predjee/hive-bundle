<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Mail;

use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;

/**
 * Follow the parcel, withdraw, and the proof of a withdrawal.
 *
 * @internal
 */
final readonly class ShopMailParts implements MailPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Notice->value => '@YiggleHive/shop/mail/_withdrawn',
            MailPlace::Action->value => '@YiggleHive/shop/mail/_follow',
            MailPlace::Link->value => '@YiggleHive/shop/mail/_withdraw',
        ];
    }
}
