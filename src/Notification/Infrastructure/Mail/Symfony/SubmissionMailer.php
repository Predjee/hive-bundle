<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Symfony;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\ConfirmationMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\StatusMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Recipient\CustomerRecipientResolver;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Renders in the form's locale, also when Mailer itself is asynchronous.
 *
 * @internal
 */
final readonly class SubmissionMailer implements SubmissionMailerInterface, ConfirmationMailerInterface, StatusMailerInterface, CustomerMailerInterface
{
    public function __construct(
        private MailerInterface $mailer,
        private SubmissionEmails $emails,
        private CustomerRecipientResolver $customers,
        private AdminMailReceivers $receivers,
        private TranslatorInterface $translator,
        private FormLocale $locale,
    ) {
    }

    #[\Override]
    public function sendSubmissionMails(FormInterface $form, SubmissionInterface $submission): void
    {
        $this->locale->run($form, function () use ($form, $submission): void {
            $this->adminMail($form, $submission);
            $this->customerConfirmation($form, $submission);
        });
    }

    #[\Override]
    public function sendAdminMail(SubmissionInterface $submission): void
    {
        $form = $submission->getForm();
        $this->locale->run($form, fn () => $this->adminMail($form, $submission));
    }

    #[\Override]
    public function sendCustomerConfirmation(SubmissionInterface $submission): void
    {
        $form = $submission->getForm();
        $this->locale->run($form, fn () => $this->customerConfirmation($form, $submission));
    }

    #[\Override]
    public function customerAddress(SubmissionInterface $submission): ?string
    {
        return $this->customers->address($submission->getForm(), $submission);
    }

    #[\Override]
    public function sendStatusMail(SubmissionInterface $submission, LifecycleMailTypeInterface $type, ?string $occurrence = null): bool
    {
        return $this->locale->run($submission->getForm(), fn (): bool => $this->statusMail($submission, new StatusMailOccasion($type, $occurrence)));
    }

    #[\Override]
    public function sendTestMails(SubmissionInterface $sample, string $to): int
    {
        return $this->locale->run($sample->getForm(), fn (): int => $this->testMails($sample, $to));
    }

    #[\Override]
    public function sendCustomerMail(SubmissionInterface $submission): bool
    {
        return $this->locale->run($submission->getForm(), fn (): bool => $this->mailCustomer($submission->getForm(), $submission));
    }

    private function statusMail(SubmissionInterface $submission, StatusMailOccasion $occasion): bool
    {
        $form = $submission->getForm();
        $customerEmail = $this->customers->address($form, $submission);
        if ($customerEmail === null) {
            return false;
        }

        $settings = $form->getMailSettings()->getStatusMail($occasion->type);
        $defaults = 'yiggle_hive.mail.status_mail.' . $occasion->type->key();
        $email = $this->emails->compose($form, $submission, false, [
            'subject' => $settings->subject ?? $this->translator->trans($defaults . '.subject', [], 'yiggle_hive'),
            'text' => $settings->text ?? '<p>' . htmlspecialchars($this->translator->trans($defaults . '.text', [
                '%form%' => $form->getTitle(),
            ], 'yiggle_hive')) . '</p>',
            'occasion' => $occasion,
        ]);
        if ($email === null) {
            return false;
        }

        $this->mailer->send($email->to($customerEmail));

        return true;
    }

    private function testMails(SubmissionInterface $sample, string $to): int
    {
        $form = $sample->getForm();
        $sent = 0;
        foreach ([true, false] as $isAdmin) {
            $email = $this->emails->compose($form, $sample, $isAdmin);
            if ($email === null) {
                continue;
            }
            $email->to($to)->subject('[Test] ' . $email->getSubject());
            $this->mailer->send($email);
            ++$sent;
        }

        return $sent;
    }

    private function adminMail(FormInterface $form, SubmissionInterface $submission): void
    {
        if (! $form->getMailSettings()->adminMail()->mode()->mailsEachSubmission()) {
            return;
        }

        $email = $this->emails->compose($form, $submission, true);
        if ($email === null || ! $this->receivers->address($email, $form, $submission)) {
            return;
        }
        $customerEmail = $this->customers->address($form, $submission);
        if ($customerEmail !== null) {
            $email->replyTo($customerEmail);
        }

        $this->mailer->send($email);
    }

    private function customerConfirmation(FormInterface $form, SubmissionInterface $submission): void
    {
        if (! $form->getMailSettings()->customerMail()->isDisabled() && $this->customers->mayMail($form, $submission)) {
            $this->mailCustomer($form, $submission);
        }
    }

    private function mailCustomer(FormInterface $form, SubmissionInterface $submission): bool
    {
        $customerEmail = $this->customers->address($form, $submission);
        if ($customerEmail === null) {
            return false;
        }

        $email = $this->emails->compose($form, $submission, false);
        if ($email === null) {
            return false;
        }

        $this->mailer->send($email->to($customerEmail));

        return true;
    }
}
