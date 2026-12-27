<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\EmailAnswerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Notification\Application\Mail\MessageHandler\SendConfirmationMailsHandler;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SentMailQueryInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListColumnInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * @internal The customer's address and whether the confirmation went out, in the submissions list.
 */
final readonly class ConfirmationSubmissionListColumn implements SubmissionListColumnInterface
{
    private const string DOMAIN = 'admin';

    public function __construct(
        private CustomerMailerInterface $customerMailer,
        private SentMailQueryInterface $sentMails,
        private TranslatorInterface $translator,
        private FieldTypeRegistryInterface $fieldTypes,
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    #[\Override]
    public function columns(array $submissions, string $locale): array
    {
        $sentAt = $this->sentMails->sentAt(
            array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $submissions),
            SendConfirmationMailsHandler::TYPE,
        );

        $columns = [];
        foreach ($submissions as $submission) {
            $address = $this->customerMailer->customerAddress($submission);
            $mailed = $address !== null && ! $submission->getForm()->getMailSettings()->customerMail()->isDisabled();
            $columns[$submission->getUuid()] = [
                'email' => $address ?? $this->firstEmailAnswer($submission),
                'confirmation' => $this->confirmation($submission, $mailed ? $sentAt[$submission->getUuid()] ?? null : null, $mailed, $locale),
            ];
        }

        return $columns;
    }

    private function confirmation(SubmissionInterface $submission, ?\DateTimeImmutable $confirmedAt, bool $mailed, string $locale): string
    {
        if ($confirmedAt !== null) {
            return $this->translator->trans('yiggle_hive.submission.confirmation.sent', [
                '%date%' => $this->clock->dateTimeText($confirmedAt, $locale),
            ], self::DOMAIN, $locale);
        }

        $key = match (true) {
            ! $mailed => 'yiggle_hive.submission.confirmation.none',
            $submission->getStatus() === SubmissionStatus::Completed => 'yiggle_hive.submission.confirmation.unsent',
            default => 'yiggle_hive.submission.confirmation.not_applicable',
        };

        return $this->translator->trans($key, [], self::DOMAIN, $locale);
    }

    /**
     * Without a confirmation address the first e-mail answer still tells people apart.
     */
    private function firstEmailAnswer(SubmissionInterface $submission): ?string
    {
        $data = $submission->getData();
        foreach ($submission->getForm()->formSteps()->ordered() as $step) {
            $answers = \is_array($data[$step->getUuid()] ?? null) ? $data[$step->getUuid()] : [];
            foreach ($step->getStepFields() as $stepField) {
                $email = $this->emailIn($stepField->getField(), $answers);
                if ($email !== null) {
                    return $email;
                }
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $answers the step's
     */
    private function emailIn(Field $field, array $answers): ?string
    {
        $answer = $answers[$field->getName()] ?? null;

        return $this->asksEmail($field) && \is_string($answer) && filter_var($answer, \FILTER_VALIDATE_EMAIL) !== false ? $answer : null;
    }

    private function asksEmail(Field $field): bool
    {
        return $this->fieldTypes->has($field->getType()) && $this->fieldTypes->get($field->getType()) instanceof EmailAnswerInterface;
    }
}
