<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * In every mail about an order that a gift card paid: how much, and what is left on the card.
 *
 * @internal
 */
final readonly class PaidWithCardMail implements MailContextProviderInterface, MailPartsInterface
{
    public function __construct(
        private GiftCardRepositoryInterface $cards,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $id = $submission->getUuid();
        $card = array_find($this->cards->usedFor($id), static fn (GiftCard $card): bool => $card->paidFor($id) > 0);

        return [
            'giftCard' => $card,
            'giftCardPaid' => $card?->paidFor($id),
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
