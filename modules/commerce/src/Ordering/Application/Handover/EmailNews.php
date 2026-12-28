<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Handover;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionEmailCorrectedEvent;

/**
 * Another system mails the customer too, so it hears of a corrected address.
 *
 * @internal
 */
#[AsEventListener]
final readonly class EmailNews
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private OrderHandoverRepositoryInterface $handovers,
        private OrderNews $news,
    ) {
    }

    public function __invoke(SubmissionEmailCorrectedEvent $event): void
    {
        $order = $this->orders->findBySubmission($event->submission);
        if ($order !== null) {
            $this->handovers->tellAgain($order->getId());
            $this->news->tell($order->getId());
        }
    }
}
