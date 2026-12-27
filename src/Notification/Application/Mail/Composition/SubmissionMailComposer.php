<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Notification\Application\Mail\Template\MailTemplateRenderer;
use Yiggle\Hive\Notification\Application\Mail\Template\MailVariableBuilder;
use Yiggle\Hive\Submission\Application\Receipt\SubmissionReceipts;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class SubmissionMailComposer
{
    private MailTemplateRenderer $templateRenderer;

    public function __construct(
        private MailConditions $conditions,
        private MailVariableBuilder $variables,
        private SubmissionReceipts $receipts,
        private MailEnvelopes $envelopes,
        private MailAnswers $answers,
        private MailContributions $contributions = new MailContributions(),
    ) {
        $this->templateRenderer = new MailTemplateRenderer();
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
        $variables = $this->variables->variables($form, $submission, $submissionData, $receipt);
        $lists = $this->variables->lists($form, $submissionData);
        $subject = $this->templateRenderer->render($statusMail['subject'] ?? $this->subjectFor($form, $isAdmin), $variables, false, $lists);
        $intro = $this->introText($form, $statusMail['text'] ?? self::mainText($form, $isAdmin), $variables, $lists, $submissionData, $isAdmin || $statusMail !== null);

        return new ComposedMail(
            envelope: $envelope,
            subject: $subject,
            context: [
                ...$this->context($form, $submission, $submissionData, $receipt, $isAdmin, $statusMail !== null),
                'mailTitle' => $isAdmin ? $form->getTitle() : $subject,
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
     * @param array<string, string> $variables
     * @param array<string, list<array<string, string>>> $lists
     * @param array<string, array<string, mixed>> $visibleData
     */
    private function introText(FormInterface $form, ?string $mainText, array $variables, array $lists, array $visibleData, bool $mainTextOnly): string
    {
        $parts = [$this->templateRenderer->render($mainText, $variables, true, $lists)];
        if (! $mainTextOnly) {
            foreach ($this->textBlocks($form, $visibleData) as $block) {
                $parts[] = $this->templateRenderer->render($block['text'], $variables, true, $lists);
            }
        }

        return implode("\n", array_filter($parts, static fn (string $part): bool => trim($part) !== ''));
    }

    /**
     * The extra texts and files whose condition holds for these answers.
     *
     * @param array<string, array<string, mixed>> $visibleData
     *
     * @return list<array{text: string, files?: list<int>, conditions?: array<string, mixed>}>
     */
    private function textBlocks(FormInterface $form, array $visibleData): array
    {
        return array_values(array_filter($form->getMailSettings()->customerMail()->textBlocks(), fn (array $block): bool => $this->conditions->meets($block['conditions'] ?? null, $visibleData)));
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

        $chosen = $statusMail === null ? array_merge([], ...array_map(static fn (array $block): array => $block['files'] ?? [], $this->textBlocks($form, $submissionData))) : [];

        return new MailAttachments(files: [...$this->contributions->files($form, $submission, $statusMail), ...$this->contributions->documents($chosen, $form)]);
    }

    private static function mainText(FormInterface $form, bool $isAdmin): ?string
    {
        return $isAdmin ? $form->getMailSettings()->adminMail()->text() : $form->getMailSettings()->customerMail()->text();
    }

    private function subjectFor(FormInterface $form, bool $isAdmin): string
    {
        $customerSubject = $isAdmin ? null : $form->getMailSettings()->customerMail()->subject();

        return ($customerSubject ?: $form->getMailSettings()->adminMail()->subject()) ?: $form->getTitle();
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
