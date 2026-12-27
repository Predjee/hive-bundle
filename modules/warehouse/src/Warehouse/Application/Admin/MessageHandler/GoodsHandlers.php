<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Warehouse\Application\Admin\Message\CountGoodsMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\MoveGoodsMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\PutInMessage;
use Yiggle\Hive\Warehouse\Application\Goods\Shelves;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\Repository\PlaceRepositoryInterface;
use Yiggle\Hive\Warehouse\Domain\WarehouseRefused;

/**
 * @internal
 */
final readonly class GoodsHandlers
{
    public function __construct(
        private Shelves $shelves,
        private PlaceRepositoryInterface $places,
    ) {
    }

    /**
     * @throws WarehouseRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function putIn(PutInMessage $message): void
    {
        $this->shelves->putIn($this->place($message->place, 'place'), $message->itemId, $message->units, $message->isNew);
    }

    /**
     * @throws WarehouseRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function move(MoveGoodsMessage $message): void
    {
        $this->shelves->move($this->place($message->from, 'from'), $this->place($message->to, 'to'), $message->itemId, $message->units);
    }

    /**
     * @throws WarehouseRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function count(CountGoodsMessage $message): void
    {
        $this->shelves->count($this->place($message->place, 'place'), $message->itemId, $message->units);
    }

    private function place(string $code, string $field): Place
    {
        return $this->places->withCode($code) ?? throw WarehouseRefused::noPlace(Place::normalized($code), $field);
    }
}
