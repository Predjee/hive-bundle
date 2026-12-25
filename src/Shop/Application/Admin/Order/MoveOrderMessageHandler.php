<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandling;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class MoveOrderMessageHandler
{
    public function __construct(
        private OrderHandling $handling,
    ) {
    }

    /**
     * @throws FulfilmentNotPossible
     */
    public function __invoke(MoveOrderMessage $message): void
    {
        $this->handling->moveSubmission($message->submissionUuid, $message->state, $message->trackingUrl, $message->tellCustomer);
    }
}
