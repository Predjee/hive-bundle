<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Admin\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Picking\Application\Admin\Message\LeaveOrderMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\PackOrderMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\PickMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\StartRoundMessage;
use Yiggle\Hive\Picking\Application\Round\StartRound;
use Yiggle\Hive\Picking\Domain\Model\PickOrder;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\FulfilmentState;

/**
 * @internal
 */
final readonly class PickRoundHandlers
{
    public function __construct(
        private PickRoundRepositoryInterface $rounds,
        private StartRound $start,
        private OrderHandlingInterface $orders,
        private OrdersToSendInterface $goods,
        private LabelledParcelsInterface $labels,
        private ClockInterface $clock,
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
        $this->send($order, $units, $message);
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

    /**
     * @param array<int, int> $units by the id of the order line
     *
     * @throws PickingRefused
     */
    private function send(PickOrder $order, array $units, PackOrderMessage $message): void
    {
        $way = ($this->goods->ofOrders([$order->getOrderId()])[$order->getOrderId()] ?? null)?->way;
        if ($way === DeliveryWay::Send && $message->withLabel) {
            $this->labels->send($order->getOrderId(), $units, true, $message->tellCustomer);

            return;
        }
        if ($way !== DeliveryWay::PickUp) {
            $this->orders->sendGoods($order->getOrderId(), $units, true, $message->trackingUrl, $message->tellCustomer);

            return;
        }
        if (! $order->isComplete()) {
            throw PickingRefused::notComplete();
        }
        $this->orders->move($order->getOrderId(), FulfilmentState::Ready, null, $message->tellCustomer);
    }
}
