<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Notification\Application\Mail\Template\MailTemplateRenderer;
use Yiggle\Hive\Notification\Application\Mail\Template\MailVariableBuilder;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The subject and the text above a mail, with the variables filled in and the extra texts whose condition holds.
 *
 * @internal
 */
final readonly class MailTexts
{
    private MailTemplateRenderer $renderer;

    public function __construct(
        private MailConditions $conditions,
        private MailVariableBuilder $variables,
        private MailWords $words,
    ) {
        $this->renderer = new MailTemplateRenderer();
    }

    /**
     * @param array<string, array<string, mixed>> $visibleData
     * @param array{subject: string, text: string, occasion: StatusMailOccasion}|null $statusMail replaces both
     *
     * @return array{subject: string, intro: string}
     */
    public function of(FormInterface $form, SubmissionInterface $submission, array $visibleData, ReceiptInterface $receipt, bool $isAdmin, ?array $statusMail): array
    {
        $variables = $this->variables->variables($form, $submission, $visibleData, $receipt);
        $lists = $this->variables->lists($form, $visibleData);
        $texts = [
            $statusMail['text'] ?? $this->words->text($form, $isAdmin, $submission),
            ...($isAdmin || $statusMail !== null ? [] : array_column($this->blocks($form, $visibleData), 'text')),
        ];
        $parts = array_map(fn (?string $text): string => $this->renderer->render($text, $variables, true, $lists), $texts);

        return [
            'subject' => $this->renderer->render($statusMail['subject'] ?? $this->words->subject($form, $isAdmin, $submission), $variables, false, $lists),
            'intro' => implode("\n", array_filter($parts, static fn (string $part): bool => trim($part) !== '')),
        ];
    }

    /**
     * The extra texts and files whose condition holds for these answers.
     *
     * @param array<string, array<string, mixed>> $visibleData
     *
     * @return list<array{text: string, files?: list<int>, conditions?: array<string, mixed>}>
     */
    public function blocks(FormInterface $form, array $visibleData): array
    {
        return array_values(array_filter($form->getMailSettings()->customerMail()->textBlocks(), fn (array $block): bool => $this->conditions->meets($block['conditions'] ?? null, $visibleData)));
    }
}
