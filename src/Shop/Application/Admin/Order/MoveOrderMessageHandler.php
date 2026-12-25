<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderProgress;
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
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class MoveOrderMessageHandler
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

    /**
     * @throws FulfilmentNotPossible
     */
    public function __invoke(MoveOrderMessage $message): void
    {
        $fulfilment = $this->fulfilments->ofSubmission($message->submissionUuid);
        $submission = $this->submissions->findByUuid($message->submissionUuid);
        $order = $submission === null ? null : $this->orders->findBySubmission($submission);
        if ($fulfilment === null || $order === null) {
            throw FulfilmentNotPossible::alreadyMoved();
        }
        if ($message->state !== FulfilmentState::Open && OrderProgress::hasEnded($order)) {
            throw FulfilmentNotPossible::orderEnded();
        }
        $now = $this->clock->now();
        $fulfilment->moveTo($message->state, $now, $message->trackingUrl);
        $this->fulfilments->save($fulfilment);
        $this->events->dispatch(new OrderFulfilmentChangedEvent($order, $fulfilment->getWay(), $message->state, $now, $fulfilment->getTrackingUrl()));
        $mail = $message->tellCustomer ? FulfilmentMailType::of($message->state) : null;
        if ($mail !== null) {
            // After the flush, as the mail reads the state. The moment tells a second parcel from the first.
            $this->bus->dispatch(new SendStatusMail($message->submissionUuid, $mail->key(), (string) $now->getTimestamp()), [new DispatchAfterCurrentBusStamp()]);
        }
    }
}
