<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @api
 *
 * @use-only
 */
interface PaymentRetryUrlGeneratorInterface
{
    /**
     * Null when it cannot be built.
     */
    public function generate(SubmissionInterface $submission): ?string;
}
