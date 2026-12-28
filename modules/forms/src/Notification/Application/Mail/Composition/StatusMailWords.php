<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Submission\Application\SubmissionNames;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a mail about a later step says: the editor's words, else ours.
 *
 * @internal
 */
final readonly class StatusMailWords
{
    private const string DEFAULTS = 'yiggle_hive.mail.status_mail.';

    public function __construct(
        private TranslatorInterface $translator,
        private SubmissionNames $names,
    ) {
    }

    /**
     * @return array{subject: string, text: string}
     */
    public function of(SubmissionInterface $submission, LifecycleMailTypeInterface $type): array
    {
        $settings = $submission->getForm()->getMailSettings()->getStatusMail($type);
        $name = [
            '%form%' => $this->names->of($submission),
        ];

        return [
            'subject' => $settings->subject ?? $this->translator->trans(self::DEFAULTS . $type->key() . '.subject', $name, 'yiggle_hive'),
            'text' => $settings->text ?? '<p>' . htmlspecialchars($this->translator->trans(self::DEFAULTS . $type->key() . '.text', $name, 'yiggle_hive')) . '</p>',
        ];
    }
}
