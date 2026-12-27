<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The page where a customer pays what was not paid yet.
 *
 * @api
 *
 * @use-only
 */
interface PayAgainInterface
{
    /**
     * Null when nothing can be paid online any more.
     */
    public function urlFor(SubmissionInterface $submission): ?string;
}
