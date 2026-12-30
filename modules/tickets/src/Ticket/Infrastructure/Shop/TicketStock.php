<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Shop;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockOnTopInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Repository\ProductTicketsRepositoryInterface;

/**
 * A product that is a ticket has as many as there are places, and none when it is called off or its sale is over.
 *
 * @internal
 */
#[AsDecorator(StockInterface::class)]
final readonly class TicketStock implements StockOnTopInterface
{
    public function __construct(
        private StockInterface $stock,
        private ProductTicketsRepositoryInterface $products,
        private PlacesLeft $places,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public function below(): StockInterface
    {
        return $this->stock;
    }

    #[\Override]
    public function onHand(string $itemId): ?int
    {
        return $this->least($this->stock->onHand($itemId), $this->products->kindsOf([$itemId])[$itemId] ?? null);
    }

    #[\Override]
    public function onHandOf(array $itemIds): array
    {
        $left = $this->stock->onHandOf($itemIds);
        foreach ($itemIds === [] ? [] : $this->products->kindsOf($itemIds) as $item => $kind) {
            $places = $this->least($left[$item] ?? null, $kind);
            if ($places !== null) {
                $left[$item] = $places;
            }
        }

        return $left;
    }

    #[\Override]
    public function take(string $itemId, int $quantity): void
    {
        $this->stock->take($itemId, $quantity);
    }

    #[\Override]
    public function putBack(string $itemId, int $quantity): void
    {
        $this->stock->putBack($itemId, $quantity);
    }

    /**
     * The places are kept beside the stock, see {@see \Yiggle\Hive\Ticket\Application\Places\TicketPlaces}.
     */
    #[\Override]
    public function exclusively(string $itemId, callable $operation): mixed
    {
        return $this->stock->exclusively($itemId, $operation);
    }

    private function least(?int $stock, ?Kind $kind): ?int
    {
        $places = match (true) {
            $kind === null => null,
            ! $kind->isForSaleAt($this->clock->now()) => 0,
            default => $this->places->unsold($kind),
        };

        return $places === null || $stock === null ? $stock ?? $places : min($stock, $places);
    }
}
