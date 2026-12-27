<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ShipOrderMessageHandler
{
    public function __construct(
        private LabelledParcelsInterface $parcels,
    ) {
    }

    /**
     * @throws \DomainException
     */
    public function __invoke(ShipOrderMessage $message): void
    {
        $this->parcels->send($message->orderId, $message->units, $message->restFollows, $message->tellCustomer);
    }
}
