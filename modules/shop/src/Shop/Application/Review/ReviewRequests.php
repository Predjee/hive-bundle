<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * One mail some days after an order was sent or collected.
 *
 * @internal
 */
final readonly class ReviewRequests
{
    /**
     * Not about orders of long ago once a shop switches this on.
     */
    private const string TOO_LATE = '-7 days';

    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
        private ReviewRequest $request,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.review_request_days')]
        private int $days = 0,
    ) {
    }

    /**
     * @return int how many were asked
     */
    public function ask(): int
    {
        if ($this->days < 1) {
            return 0;
        }
        $until = $this->clock->now()->modify(\sprintf('-%d days', $this->days));
        $asked = 0;
        foreach ($this->fulfilments->toReview($until->modify(self::TOO_LATE), $until) as $fulfilment) {
            $submission = $this->submissions->findByUuid($fulfilment->getSubmissionUuid());
            $order = $submission === null ? null : $this->orders->findBySubmission($submission);
            // Marked first: rather no request than two.
            $fulfilment->reviewAsked($this->clock->now());
            $this->fulfilments->save($fulfilment);
            $asked += $order !== null && $this->request->send($order) ? 1 : 0;
        }

        return $asked;
    }
}
