<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * In every mail about an order that a gift card paid: how much, and what is left on the card.
 *
 * @internal
 */
final readonly class PaidWithCardMail implements MailContextProviderInterface, MailPartsInterface
{
    public function __construct(
        private CardOfOrder $cards,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $paid = $this->cards->of($submission->getUuid());

        return [
            'giftCard' => $paid['card'] ?? null,
            'giftCardPaid' => $paid['minor'] ?? null,
        ];
    }

    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Notice->value => '@YiggleHive/shop/mail/_paid_with_card',
        ];
    }
}
