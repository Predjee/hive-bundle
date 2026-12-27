<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindMailsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * What a mail says: the editor's words, else those of the kind of form, else its title.
 *
 * @internal
 */
final readonly class MailWords
{
    public function __construct(
        private FormKindRegistry $kinds,
        private TranslatorInterface $translator,
    ) {
    }

    public function subject(FormInterface $form, bool $isAdmin): string
    {
        $kind = $this->kindOf($form);
        $settings = $form->getMailSettings();
        $words = $isAdmin
            ? [$settings->adminMail()->subject(), $this->trans($kind?->organisationMailSubject())]
            : [$settings->customerMail()->subject(), $this->trans($kind?->customerMailSubject()), $settings->adminMail()->subject()];

        return array_find($words, static fn (?string $subject): bool => $subject !== null && $subject !== '') ?? $form->getTitle();
    }

    public function text(FormInterface $form, bool $isAdmin): ?string
    {
        if ($isAdmin) {
            return $form->getMailSettings()->adminMail()->text();
        }

        $own = $form->getMailSettings()->customerMail()->text();
        if ($own !== null && trim(strip_tags($own)) !== '') {
            return $own;
        }

        $text = $this->trans($this->kindOf($form)?->customerMailText());

        return $text === '' ? null : '<p>' . htmlspecialchars($text) . '</p>';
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
