<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Repository;

use Yiggle\Hive\Payment\Domain\Model\PaymentLeftOpen;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
interface SubmissionPaymentStoreInterface extends SubmissionPaymentRepositoryInterface
{
    /**
     * The caller flushes; saving the submission flushes it too.
     */
    public function add(SubmissionPayment $payment): void;

    public function save(SubmissionPayment $payment): void;

    /**
     * One request at a time per submission: the submission, its payments and its order are read again first, and what $do
     * changes is stored together or not at all.
     *
     * @template T
     *
     * @param \Closure(): T $do
     *
     * @return T
     */
    public function exclusively(SubmissionInterface $submission, \Closure $do): mixed;

    /**
     * Those with a change or refund that is not finished, and those the provider still has to say something about.
     *
     * @return list<PaymentLeftOpen>
     */
    public function leftOpen(\DateTimeImmutable $createdAfter, \DateTimeImmutable $createdBefore): array;

    /**
     * @param list<string> $ids
     */
    public function checked(array $ids, \DateTimeImmutable $at): void;

    public function get(string $id): ?SubmissionPayment;

    /**
     * As another request left it.
     */
    public function reread(SubmissionPayment $payment): void;

    /**
     * Started in the window without a final status: usually a missed webhook.
     */
    public function countOpen(\DateTimeImmutable $createdAfter, \DateTimeImmutable $createdBefore): int;
}
