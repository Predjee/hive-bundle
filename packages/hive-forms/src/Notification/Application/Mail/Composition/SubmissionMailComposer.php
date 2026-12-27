<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Receipt\SubmissionReceipts;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class SubmissionMailComposer
{
    public function __construct(
        private MailConditions $conditions,
        private SubmissionReceipts $receipts,
        private MailEnvelopes $envelopes,
        private MailAnswers $answers,
        private MailTexts $texts,
        private MailContributions $contributions = new MailContributions(),
    ) {
    }

    /**
     * @param array{subject: string, text: string, occasion: StatusMailOccasion}|null $statusMail replaces subject and intro of a status mail
     * @return ComposedMail|null null when there is no valid sender address
     */
    public function compose(FormInterface $form, SubmissionInterface $submission, bool $isAdmin, ?array $statusMail = null): ?ComposedMail
    {
        // The questions as answered, also when the form changed since; the settings stay the form's own.
        $form = $submission->answeredForm($form);
        $envelope = $this->envelopes->for($form, $submission);
        if ($envelope === null) {
            return null;
        }
        $submissionData = $this->conditions->visibleData($form, $submission);
        $receipt = $this->receipts->of($submission, $submissionData);
        ['subject' => $subject, 'intro' => $intro] = $this->texts->of($form, $submission, $submissionData, $receipt, $isAdmin, $statusMail);

        return new ComposedMail(
            envelope: $envelope,
            subject: $subject,
            context: [
                ...$this->context($form, $submission, $submissionData, $receipt, $isAdmin, $statusMail !== null),
                'mailTitle' => $subject,
                'branding' => $envelope->branding,
                'senderName' => $envelope->fromName,
                'introText' => $intro,
                'introPlain' => self::plain($intro),
                ...$this->contributions->context($form, $submission, $statusMail['occasion'] ?? null),
            ],
            attachments: $this->attachments($form, $submission, $submissionData, $isAdmin, $statusMail['occasion'] ?? null),
        );
    }

    /**
     * A status mail shows the receipt whenever there is one, never a copy of the answers.
     *
     * @param array<string, array<string, mixed>> $submissionData
     * @return array<string, mixed>
     */
    private function context(FormInterface $form, SubmissionInterface $submission, array $submissionData, ReceiptInterface $receipt, bool $isAdmin, bool $isStatusMail): array
    {
        $settings = $form->getMailSettings();
        $displayFields = $this->answers->fields($form, $submission, $submissionData, $isAdmin);

        return [
            'hiveForm' => $form,
            'forOrganisation' => $isAdmin,
            'fields' => $displayFields,
            'showData' => ! $isStatusMail && ($isAdmin ? $settings->adminMail()->includesFormCopy() : ($settings->customerMail()->includesFormCopy() || \count($displayFields) > 0)),
            'receipt' => ! $isStatusMail ? $this->receiptFor($form, $receipt, $isAdmin) : ($receipt->isEmpty() ? null : $receipt),
            'currency' => $submission->getCurrency(),
            'reference' => $submission->getReference(),
        ];
    }

    /**
     * The organisation gets the uploaded files with the submission; the customer gets what other contexts made for it
     * and, with the confirmation, what the editor chose to send along.
     *
     * @param array<string, array<string, mixed>> $submissionData
     */
    private function attachments(FormInterface $form, SubmissionInterface $submission, array $submissionData, bool $isAdmin, ?StatusMailOccasion $statusMail): MailAttachments
    {
        if ($isAdmin) {
            return new MailAttachments($statusMail !== null ? [] : $this->answers->attachments($form, $submissionData));
        }

        $chosen = $statusMail === null ? array_merge([], ...array_map(static fn (array $block): array => $block['files'] ?? [], $this->texts->blocks($form, $submissionData))) : [];

        return new MailAttachments(files: [...$this->contributions->files($form, $submission, $statusMail), ...$this->contributions->documents($chosen, $form)]);
    }

    private function receiptFor(FormInterface $form, ReceiptInterface $receipt, bool $isAdmin): ?ReceiptInterface
    {
        $enabled = $isAdmin ? $form->getMailSettings()->adminMail()->includesReceipt() : $form->getMailSettings()->customerMail()->includesReceipt();

        return $enabled && ! $receipt->isEmpty() ? $receipt : null;
    }

    private static function plain(string $html): string
    {
        $text = preg_replace(['#<br\s*/?>#i', '#</(p|div|li|h[1-6])>#i'], ["\n", "\n\n"], $html) ?? $html;
        $text = html_entity_decode(strip_tags($text), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }
}
