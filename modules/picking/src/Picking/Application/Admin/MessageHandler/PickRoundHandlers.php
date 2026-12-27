<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Admin\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Picking\Application\Admin\Message\LeaveOrderMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\PackOrderMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\PickMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\StartRoundMessage;
use Yiggle\Hive\Picking\Application\Orders\AllOrders;
use Yiggle\Hive\Picking\Application\Orders\PackedBox;
use Yiggle\Hive\Picking\Application\Round\StartRound;
use Yiggle\Hive\Picking\Domain\Event\BoxSentEvent;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * @internal
 */
final readonly class PickRoundHandlers
{
    public function __construct(
        private PickRoundRepositoryInterface $rounds,
        private StartRound $start,
        private AllOrders $orders,
        private ClockInterface $clock,
        private EventDispatcherInterface $events,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function start(StartRoundMessage $message): PickRound
    {
        return $this->start->with($message->orderIds, $message->pickerId);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function pick(PickMessage $message): PickRound
    {
        return $this->rounds->change($message->roundId, static fn (PickRound $round) => $round->pick($message->product, $message->units, $message->noMore));
    }

    /**
     * @throws PickingRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function pack(PackOrderMessage $message): PickRound
    {
        // Closed first, so a second picker at the same box is refused while a carrier makes the label.
        $round = $this->rounds->change($message->roundId, function (PickRound $round) use ($message): void {
            $round->order($message->orderId)->requirePacked();
            $round->close($message->orderId, $this->clock->now());
        });
        $order = $round->closed($message->orderId);
        try {
            $this->orders->send($order->getOrderId(), new PackedBox($order->sendable() ?: throw PickingRefused::emptyBox(), $order->isComplete(), $message->trackingUrl, $message->tellCustomer, $message->withLabel));
        } catch (\Throwable $refusal) {
            // What was refused stays in the round.
            $this->rounds->change($message->roundId, static fn (PickRound $round) => $round->takeBack($message->orderId));

            throw $refusal instanceof \DomainException && ! $refusal instanceof RefusedChangeInterface ? PickingRefused::because($refusal->getMessage(), $refusal) : $refusal;
        }
        $this->events->dispatch(new BoxSentEvent($message->orderId, $order->getReference(), $order->unitsByItem()));

        return $round;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function leave(LeaveOrderMessage $message): PickRound
    {
        return $this->rounds->change($message->roundId, fn (PickRound $round) => $round->close($message->orderId, $this->clock->now()));
    }
}
