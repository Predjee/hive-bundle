<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Where in the admin an editor finds a submission, for a link of your own.
 *
 * @api
 *
 * @use-only
 */
interface SubmissionPlaceInterface
{
    /**
     * @return string the path after `#`
     */
    public function of(FormInterface $form, string $submissionUuid): string;
}
