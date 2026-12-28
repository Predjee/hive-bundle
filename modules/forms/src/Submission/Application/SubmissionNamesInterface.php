<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What to call a submission in a sentence to the customer.
 *
 * @api
 *
 * @use-only
 */
interface SubmissionNamesInterface
{
    public function of(SubmissionInterface $submission): string;

    /**
     * Null when the title of the form says it.
     */
    public function ownNameOf(SubmissionInterface $submission): ?string;
}
