<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Review\Reviewer;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionReference;

/**
 * An order by its number and the address it was placed with.
 *
 * @internal
 */
final readonly class FindOrder
{
    public function __construct(
        private WithdrawalRepositoryInterface $orders,
        private Reviewer $customer,
    ) {
    }

    public function with(string $reference, string $email): ?OrderInterface
    {
        $normalized = SubmissionReference::normalize($reference);
        $order = $normalized === null ? null : $this->orders->orderWithReference($normalized);
        $known = $order === null ? null : $this->customer->email($order->getSubmission());

        return $known !== null && mb_strtolower($known) === mb_strtolower(trim($email)) ? $order : null;
    }
}
