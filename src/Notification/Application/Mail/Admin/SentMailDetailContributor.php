<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Admin;

use Yiggle\Hive\Notification\Application\Mail\Composition\MailSender;
use Yiggle\Hive\Notification\Application\Mail\Confirmation\ConfirmationDelivery;
use Yiggle\Hive\Notification\Application\Mail\MessageHandler\SendStatusMailHandler;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SentMailQueryInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailContributorInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal Puts every sent notification on the timeline of the submission detail.
 */
final readonly class SentMailDetailContributor implements SubmissionDetailContributorInterface
{
    private const array NAMED_UNSENT = [ConfirmationDelivery::CUSTOMER_TYPE, ConfirmationDelivery::ADMIN_TYPE];

    public function __construct(
        private SentMailQueryInterface $sentMails,
        private CustomerMailerInterface $customers,
        private MailSender $sender,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        return [];
    }

    #[\Override]
    public function actionRoutes(): array
    {
        return [];
    }

    #[\Override]
    public function timeline(SubmissionInterface $submission): array
    {
        $events = [];
        $canSend = $this->sender->canSend($submission->getForm());
        foreach ($this->sentMails->sentFor($submission->getUuid()) as $type => $sentAt) {
            if ($this->wentOut($submission, $type)) {
                $events[] = [self::eventKey(explode(SendStatusMailHandler::OCCURRENCE_SEPARATOR, $type, 2)[0], $canSend), $sentAt];
            }
        }

        return $events;
    }

    /**
     * Without a sender the mail was handled but never left, which the editor has to see.
     */
    private static function eventKey(string $type, bool $canSend): string
    {
        if ($canSend) {
            return 'mail.' . $type;
        }

        return 'mail_unsent.' . (\in_array($type, self::NAMED_UNSENT, true) ? $type : 'other');
    }

    /**
     * Logged once handled, also when there was nobody to send to, so the queue does not retry; only a mail that could
     * have gone out shows as sent.
     */
    private function wentOut(SubmissionInterface $submission, string $type): bool
    {
        $settings = $submission->getForm()->getMailSettings();

        return match ($type) {
            ConfirmationDelivery::CUSTOMER_TYPE => ! $settings->customerMail()->isDisabled() && $this->customers->customerAddress($submission) !== null,
            ConfirmationDelivery::ADMIN_TYPE => $settings->adminMail()->mode()->mailsEachSubmission() && $settings->adminMail()->receivers() !== [],
            default => true,
        };
    }
}
