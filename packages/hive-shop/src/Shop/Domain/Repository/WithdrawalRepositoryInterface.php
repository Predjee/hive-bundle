<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;

/**
 * @internal
 */
interface WithdrawalRepositoryInterface
{
    /**
     * @return list<Withdrawal> oldest first, by the submission that placed the order
     */
    public function ofOrder(string $orderSubmissionUuid): array;

    /**
     * What a submission of the withdrawal form is about; null when it matched no order.
     */
    public function of(string $submissionUuid): ?Withdrawal;

    public function orderWithReference(string $reference): ?OrderInterface;

    /**
     * @param list<string> $orderIds
     * @return list<string> those a customer withdrew from and nobody settled yet
     */
    public function openAmong(array $orderIds): array;

    public function record(Withdrawal $withdrawal): void;
}
