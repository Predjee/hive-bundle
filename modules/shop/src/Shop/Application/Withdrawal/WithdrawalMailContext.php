<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Withdrawal;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The date and time in the confirmation of a withdrawal, and the link to withdraw in the mails about an order.
 *
 * @internal
 */
final readonly class WithdrawalMailContext implements MailContextProviderInterface
{
    public function __construct(
        private FormLocaleInterface $locale,
        private WithdrawalLink $link,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $locale = $this->locale->of($form);

        return [
            'withdrawnAt' => $form->getKind() !== WithdrawalFormKind::KEY || $statusMail !== null ? null : $this->moment($submission->getCreatedAt(), $locale),
            'withdrawalUrl' => $statusMail === null || $statusMail->type instanceof FulfilmentMailType ? $this->link->of($submission, $locale) : null,
        ];
    }

    private function moment(\DateTimeImmutable $at, string $locale): string
    {
        // With its time zone, as this is the customer's proof of when it was sent.
        return $this->clock->dateTimeText($at, $locale, \IntlDateFormatter::LONG, \IntlDateFormatter::LONG);
    }
}
