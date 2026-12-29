<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application;

use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Kind\FormKindWithOwnSubmissionsInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Where in the admin an editor finds a submission: in the inbox of its form, or in the screen its kind has for them.
 *
 * @internal
 */
final readonly class SubmissionPlace implements SubmissionPlaceInterface
{
    public function __construct(
        private FormKindRegistry $kinds,
    ) {
    }

    #[\Override]
    public function of(FormInterface $form, string $submissionUuid): string
    {
        $kind = $this->kinds->of($form);

        return $kind instanceof FormKindWithOwnSubmissionsInterface
            ? str_replace('%submission%', rawurlencode($submissionUuid), $kind->submissionPath())
            : \sprintf('/forms/%s/submissions?submission=%s', rawurlencode($form->getUuid()), rawurlencode($submissionUuid));
    }
}
