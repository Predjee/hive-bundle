<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ticket\Application\Admin\Message\SellAtDoor;
use Yiggle\Hive\Ticket\Application\Admin\Message\TakeBackSale;
use Yiggle\Hive\Ticket\Application\Door\DoorTill;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * @internal
 */
final readonly class TillHandlers
{
    public function __construct(
        private DoorTill $till,
    ) {
    }

    /**
     * @return list<Ticket>
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function sell(SellAtDoor $message): array
    {
        return $this->till->sell($message);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function takeBack(TakeBackSale $message): void
    {
        $this->till->takeBack($message->saleId);
    }
}
