<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\Event\OrderFulfilmentChangedEvent;
use Yiggle\Hive\Shop\Domain\Event\OrderParcelSentEvent;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;

/**
 * Tells other code, and the customer when the editor wants it, where the goods are.
 *
 * @internal
 */
final readonly class GoodsNews
{
    public function __construct(
        private EventDispatcherInterface $events,
        private MessageBusInterface $bus,
    ) {
    }

    public function moved(OrderInterface $order, Fulfilment $fulfilment, \DateTimeImmutable $at, bool $tellCustomer): void
    {
        $state = $fulfilment->getState();
        $this->events->dispatch(new OrderFulfilmentChangedEvent($order, $fulfilment->getWay(), $state, $at, $fulfilment->getTrackingUrl()));
        $mail = $tellCustomer ? FulfilmentMailType::of($state) : null;
        if ($mail !== null) {
            $this->mail($order, $mail, $at);
        }
    }

    public function partSent(OrderInterface $order, \DateTimeImmutable $at, ?string $trackingUrl, bool $tellCustomer): void
    {
        $this->events->dispatch(new OrderParcelSentEvent($order, $at, $trackingUrl));
        if ($tellCustomer) {
            $this->mail($order, FulfilmentMailType::Sent, $at);
        }
    }

    /**
     * After the flush, as the mail reads what was stored. The moment tells a second parcel from the first.
     */
    private function mail(OrderInterface $order, FulfilmentMailType $mail, \DateTimeImmutable $at): void
    {
        $this->bus->dispatch(new SendStatusMail($order->getSubmission()->getUuid(), $mail->key(), (string) $at->getTimestamp()), [new DispatchAfterCurrentBusStamp()]);
    }
}
