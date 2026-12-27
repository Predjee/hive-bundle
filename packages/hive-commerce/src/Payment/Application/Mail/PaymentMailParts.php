<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Mail;

use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;

/**
 * The button to pay while a payment is open, and what became of the payment.
 *
 * @internal
 */
final readonly class PaymentMailParts implements MailPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Action->value => '@YiggleHive/payment/mail/_pay',
            MailPlace::Reference->value => '@YiggleHive/payment/mail/_status',
        ];
    }
}
