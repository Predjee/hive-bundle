<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindMailsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\KindMailWordingInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailWordingInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a mail says: the editor's words, else those of the kind of form, else what fits what somebody did.
 *
 * @internal
 */
final readonly class MailWords
{
    /**
     * @param iterable<MailWordingInterface> $wordings
     */
    public function __construct(
        private FormKindRegistry $kinds,
        private TranslatorInterface $translator,
        #[AutowireIterator(MailWordingInterface::class)]
        private iterable $wordings = [],
    ) {
    }

    public function subject(FormInterface $form, bool $isAdmin, ?SubmissionInterface $submission = null): string
    {
        $kind = $this->kindOf($form);
        $settings = $form->getMailSettings();
        $words = $isAdmin
            ? [$settings->adminMail()->subject(), $this->trans($kind?->organisationMailSubject())]
            : [$settings->customerMail()->subject(), $this->wording($form, $submission, $kind !== null)?->subject, $this->trans($kind?->customerMailSubject())];

        return array_find($words, static fn (?string $subject): bool => $subject !== null && $subject !== '') ?? $form->getTitle();
    }

    public function text(FormInterface $form, bool $isAdmin, ?SubmissionInterface $submission = null): ?string
    {
        if ($isAdmin) {
            return $form->getMailSettings()->adminMail()->text();
        }

        $own = $form->getMailSettings()->customerMail()->text();
        if ($own !== null && trim(strip_tags($own)) !== '') {
            return $own;
        }

        $kind = $this->kindOf($form);
        $text = $this->wording($form, $submission, $kind !== null)->text ?? $this->trans($kind?->customerMailText());

        return $text === '' ? null : '<p>' . htmlspecialchars($text) . '</p>';
    }

    private function wording(FormInterface $form, ?SubmissionInterface $submission, bool $ofKind): ?MailWording
    {
        if ($submission === null) {
            return null;
        }
        foreach ($this->wordings as $source) {
            $wording = $ofKind && ! $source instanceof KindMailWordingInterface ? null : $source->wording($form, $submission);
            if ($wording !== null) {
                return $wording;
            }
        }

        return null;
    }

    private function kindOf(FormInterface $form): ?FormKindMailsInterface
    {
        $kind = $this->kinds->of($form);

        return $kind instanceof FormKindMailsInterface ? $kind : null;
    }

    private function trans(?string $key): string
    {
        return $key === null ? '' : $this->translator->trans($key, [], 'yiggle_hive');
    }
}
