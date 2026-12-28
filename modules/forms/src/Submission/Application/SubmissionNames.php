<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Kind\FormKindWithOwnSubmissionsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * As its kind of form says, else the title of the form.
 *
 * @internal
 */
final readonly class SubmissionNames implements SubmissionNamesInterface
{
    public function __construct(
        private FormKindRegistry $kinds,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function of(SubmissionInterface $submission): string
    {
        return $this->ownNameOf($submission) ?? $submission->getForm()->getTitle();
    }

    #[\Override]
    public function ownNameOf(SubmissionInterface $submission): ?string
    {
        $form = $submission->getForm();
        $kind = $this->kinds->of($form);

        return $kind instanceof FormKindWithOwnSubmissionsInterface ? $this->translator->trans($kind->submissionName(), [
            '%reference%' => $submission->getReference(),
        ], 'yiggle_hive', $form->getSubmissionSettings()->getLocale()) : null;
    }
}
