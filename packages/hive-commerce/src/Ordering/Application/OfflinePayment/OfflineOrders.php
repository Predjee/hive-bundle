<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OfflinePayment;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
final readonly class OfflineOrders
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
    ) {
    }

    /**
     * @throws OfflinePaymentNotPossible
     */
    public function ofSubmission(string $submissionUuid): OrderInterface
    {
        $submission = $this->submissions->findByUuid($submissionUuid);

        return ($submission === null ? null : $this->orders->findBySubmission($submission))
            ?? throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NOT_OFFLINE);
    }
}
