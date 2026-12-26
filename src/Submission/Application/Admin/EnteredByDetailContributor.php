<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Who filled it in for the customer.
 *
 * @internal
 */
final readonly class EnteredByDetailContributor implements SubmissionSectionsInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private ?EditorsInterface $editors = null,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $editor = Submission::of($submission)->getEnteredBy();
        if ($editor === null) {
            return [];
        }
        $name = $this->editors?->namesOf([$editor])[$editor] ?? null;

        return [SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans($name === null ? 'yiggle_hive.submission.inbox.detail.entered_by_somebody' : 'yiggle_hive.submission.inbox.detail.entered_by', [
            '%name%' => (string) $name,
        ], 'admin', $locale))];
    }
}
