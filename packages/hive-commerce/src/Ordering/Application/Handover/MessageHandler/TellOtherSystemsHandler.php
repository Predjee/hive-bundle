<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Handover\MessageHandler;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrders;
use Yiggle\Hive\Ordering\Application\Connection\OrderRefused;
use Yiggle\Hive\Ordering\Application\Handover\Message\TellOtherSystems;
use Yiggle\Hive\Ordering\Application\Handover\OutgoingOrders;
use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;

/**
 * It keeps its own waiting times and never throws for a system that is away, as one of them must not hold up another.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class TellOtherSystemsHandler
{
    /**
     * Longer than any answer takes; a worker that stopped halfway leaves the order to the next one after this.
     */
    private const string CLAIM = '+10 minutes';

    public function __construct(
        private ConnectedOrders $systems,
        private OrderHandoverRepositoryInterface $handovers,
        private OutgoingOrders $orders,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(TellOtherSystems $message): void
    {
        foreach ($this->handovers->due($this->systems->names(), $this->clock->now(), $message->orderId) as $handover) {
            if ($this->handovers->claim($handover, $this->clock->now()->modify(self::CLAIM))) {
                $this->tell($handover);
            }
        }
    }

    private function tell(OrderHandover $handover): void
    {
        $system = $this->systems->find($handover->getSystem());
        $state = $handover->getOrder()->getState();
        try {
            $reply = $system?->tell($this->orders->of($handover->getOrder()), $handover->getReference());
        } catch (OrderRefused $refused) {
            $handover->refused($refused->getMessage(), $this->clock->now());
            $this->handovers->save($handover);

            return;
        } catch (\Throwable $exception) {
            $this->logger->warning('Yiggle Hive: another system was not told about an order, it is tried again later.', [
                'system' => $handover->getSystem(),
                'order' => $handover->getOrder()->getId(),
                'exception' => $exception,
            ]);
            $handover->unanswered($this->clock->now());
            $this->handovers->save($handover);

            return;
        }
        if ($reply?->reference === null) {
            $this->handovers->remove($handover);

            return;
        }
        $handover->taken($state, $reply->reference, $reply->url, $this->clock->now());
        $this->handovers->save($handover);
    }
}
