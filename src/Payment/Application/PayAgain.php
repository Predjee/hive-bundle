<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class PayAgain implements PayAgainInterface
{
    public function __construct(
        private PaymentRetryUrlGeneratorInterface $links,
        private RetryablePayments $retryable,
    ) {
    }

    #[\Override]
    public function urlFor(SubmissionInterface $submission): ?string
    {
        return $this->retryable->allows($submission) ? $this->links->generate($submission) : null;
    }
}
