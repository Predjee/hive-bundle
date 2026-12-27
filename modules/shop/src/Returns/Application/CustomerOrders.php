<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
final readonly class CustomerOrders
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
    ) {
    }

    public function of(string $submissionUuid): ?OrderInterface
    {
        $submission = $this->submissions->findByUuid($submissionUuid);

        return $submission === null ? null : $this->orders->findBySubmission($submission);
    }
}
