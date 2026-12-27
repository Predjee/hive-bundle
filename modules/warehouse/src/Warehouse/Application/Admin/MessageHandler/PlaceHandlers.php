<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Warehouse\Application\Admin\Message\AddPlacesMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\ChangePlaceMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\RemovePlaceMessage;
use Yiggle\Hive\Warehouse\Application\Places\PlaceSeries;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;
use Yiggle\Hive\Warehouse\Domain\Repository\PlaceRepositoryInterface;
use Yiggle\Hive\Warehouse\Domain\WarehouseRefused;

/**
 * @internal
 */
final readonly class PlaceHandlers
{
    public function __construct(
        private PlaceRepositoryInterface $places,
        private GoodsRepositoryInterface $goods,
    ) {
    }

    /**
     * @return int how many were added
     *
     * @throws WarehouseRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function add(AddPlacesMessage $message): int
    {
        $places = array_map(static fn (string $code): Place => new Place($code, $message->isReserve), PlaceSeries::codes($message->from, $message->to));
        $taken = $this->places->taken(array_map(static fn (Place $place): string => $place->getCode(), $places));
        if ($taken !== []) {
            throw WarehouseRefused::codeTaken($taken[0]);
        }
        $this->places->add(...$places);

        return \count($places);
    }

    /**
     * @throws WarehouseRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function change(ChangePlaceMessage $message): Place
    {
        $place = $this->places->get($message->id);
        $other = $this->places->withCode($message->code);
        if ($other !== null && $other !== $place) {
            throw WarehouseRefused::codeTaken($other->getCode());
        }
        $place->rename($message->code);
        $place->keepAs($message->isReserve);

        return $place;
    }

    /**
     * @throws WarehouseRefused
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemovePlaceMessage $message): void
    {
        $place = $this->places->get($message->id);
        $isEmpty = $this->goods->exclusively([$place], function () use ($place): bool {
            $isEmpty = $this->goods->on([$place->getId()]) === [];
            if ($isEmpty) {
                $this->places->remove($place);
            }

            return $isEmpty;
        });
        if (! $isEmpty) {
            throw WarehouseRefused::notEmpty($place->getCode());
        }
    }
}
