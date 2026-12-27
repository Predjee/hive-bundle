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
        $round = $this->rounds->get($message->roundId);
        $round->pick($message->product, $message->units, $message->noMore);

        return $round;
    }

    /**
     * @throws PickingRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function pack(PackOrderMessage $message): PickRound
    {
        $round = $this->rounds->get($message->roundId);
        $order = $round->order($message->orderId);
        if (! $order->isPicked()) {
            throw PickingRefused::notPicked();
        }
        $units = $order->sendable();
        if ($units === []) {
            throw PickingRefused::emptyBox();
        }
        try {
            $this->orders->send($order->getOrderId(), new PackedBox($units, $order->isComplete(), $message->trackingUrl, $message->tellCustomer, $message->withLabel));
        } catch (\DomainException $refusal) {
            throw $refusal instanceof RefusedChangeInterface ? $refusal : PickingRefused::because($refusal->getMessage(), $refusal);
        }
        $this->events->dispatch(new BoxSentEvent($message->orderId, $order->getReference(), $order->unitsByItem()));
        // What was refused stays in the round.
        $round->close($message->orderId, $this->clock->now());

        return $round;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function leave(LeaveOrderMessage $message): PickRound
    {
        $round = $this->rounds->get($message->roundId);
        $round->close($message->orderId, $this->clock->now());

        return $round;
    }
}
