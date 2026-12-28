<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Retention;

use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Application\Retention\SubmissionRecordHoldInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What was sold belongs to the books, also without an invoice: an order that money came in for stays as a record for as long as an invoice does.
 *
 * @internal
 */
final readonly class OrderRecordHold implements SubmissionRecordHoldInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.keep_years')]
        private int $keepYears = 7,
    ) {
    }

    #[\Override]
    public function holds(SubmissionInterface $submission): bool
    {
        $order = $this->orders->findBySubmission($submission);

        return $order !== null
            && $order->getPlacedAt() > $this->clock->now()->modify(\sprintf('-%d years', $this->keepYears))
            && ($order->getPaidAt() !== null || $order->getOpenAmount()->minor !== $order->getTotal()->minor);
    }
}
