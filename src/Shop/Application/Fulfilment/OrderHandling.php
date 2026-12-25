<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Event\OrderFulfilmentChangedEvent;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Nothing is sent for an order that was cancelled or paid back in the meantime.
 *
 * @internal
 */
final readonly class OrderHandling implements OrderHandlingInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
        private ClockInterface $clock,
        private MessageBusInterface $bus,
        private EventDispatcherInterface $events,
    ) {
    }

    #[\Override]
    public function move(string $orderId, FulfilmentState $state, ?string $trackingUrl = null, bool $tellCustomer = true): bool
    {
        $fulfilment = $this->fulfilments->ofOrder($orderId) ?? throw FulfilmentNotPossible::alreadyMoved();
        if ($fulfilment->getState() === $state) {
            return false;
        }
        $this->moveSubmission($fulfilment->getSubmissionUuid(), $state, $trackingUrl, $tellCustomer);

        return true;
    }

    /**
     * @throws FulfilmentNotPossible
     */
    public function moveSubmission(string $submissionUuid, FulfilmentState $state, ?string $trackingUrl, bool $tellCustomer): void
    {
        $fulfilment = $this->fulfilments->ofSubmission($submissionUuid);
        $order = $this->orderOf($submissionUuid);
        if ($fulfilment === null || $order === null) {
            throw FulfilmentNotPossible::alreadyMoved();
        }
        if ($state !== FulfilmentState::Open && OrderProgress::hasEnded($order)) {
            throw FulfilmentNotPossible::orderEnded();
        }
        $now = $this->clock->now();
        $fulfilment->moveTo($state, $now, $trackingUrl);
        $this->fulfilments->save($fulfilment);
        $this->events->dispatch(new OrderFulfilmentChangedEvent($order, $fulfilment->getWay(), $state, $now, $fulfilment->getTrackingUrl()));
        $mail = $tellCustomer ? FulfilmentMailType::of($state) : null;
        if ($mail !== null) {
            // After the flush, as the mail reads the state. The moment tells a second parcel from the first.
            $this->bus->dispatch(new SendStatusMail($submissionUuid, $mail->key(), (string) $now->getTimestamp()), [new DispatchAfterCurrentBusStamp()]);
        }
    }

    private function orderOf(string $submissionUuid): ?OrderInterface
    {
        $submission = $this->submissions->findByUuid($submissionUuid);

        return $submission === null ? null : $this->orders->findBySubmission($submission);
    }
}
