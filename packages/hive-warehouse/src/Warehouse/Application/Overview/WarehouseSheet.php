<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Overview;

use Yiggle\Hive\Catalog\Application\Product\ItemCard;
use Yiggle\Hive\Catalog\Application\Product\ItemCardsInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Warehouse\Application\Goods\WaitingUnitsInterface;
use Yiggle\Hive\Warehouse\Domain\Model\GoodsMove;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\Model\PlacedGoods;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;
use Yiggle\Hive\Warehouse\Domain\Repository\PlaceRepositoryInterface;

/**
 * The warehouse as somebody looks at it: by place, or by product.
 *
 * @internal
 */
final readonly class WarehouseSheet
{
    private const int PER_PAGE = 50;

    private const int MOST_PRODUCTS = 20;

    private const int MOVES = 50;

    public function __construct(
        private PlaceRepositoryInterface $places,
        private GoodsRepositoryInterface $goods,
        private ItemCardsInterface $cards,
        private StockInterface $stock,
        private WaitingUnitsInterface $waiting,
        private EditorsInterface $editors,
    ) {
    }

    /**
     * @return array{places: list<array<string, mixed>>, total: int, perPage: int, products: list<array<string, mixed>>}
     */
    public function search(string $text, int $page, string $locale): array
    {
        $text = trim($text);
        // A code that is on a shelf means that shelf, whatever product has it in its name.
        $isPlace = $text !== '' && $this->places->withCode($text) !== null;
        $found = $text === '' || $isPlace ? [] : $this->cards->find($text, $locale, self::MOST_PRODUCTS);
        [$places, $total] = $this->places->page($text === '' ? null : $text, max(1, $page), self::PER_PAGE);

        return [
            'places' => $this->shelves($places, $locale),
            'total' => $total,
            'perPage' => self::PER_PAGE,
            'products' => $this->products($found, $locale),
        ];
    }

    /**
     * @return array<string, mixed>|null null when the catalogue does not have it any more
     */
    public function product(string $itemId, string $locale): ?array
    {
        $product = $this->products([$itemId], $locale)[0] ?? null;
        $moves = $this->goods->movesOf($itemId, self::MOVES);
        $names = $this->editors->namesOf(array_values(array_unique(array_filter(array_map(static fn (GoodsMove $move): ?int => $move->getMovedBy(), $moves)))));

        return $product === null ? null : [
            ...$product,
            'moves' => array_map(static fn (GoodsMove $move): array => [
                'id' => $move->getId(),
                'kind' => $move->getKind()->value,
                'units' => $move->getUnits(),
                'from' => $move->getFrom(),
                'to' => $move->getTo(),
                'at' => $move->getMovedAt()->format(\DATE_ATOM),
                'by' => $names[$move->getMovedBy() ?? 0] ?? null,
                'order' => $move->getReference(),
            ], $moves),
        ];
    }

    /**
     * @param list<Place> $places
     *
     * @return list<array<string, mixed>>
     */
    private function shelves(array $places, string $locale): array
    {
        $on = [];
        foreach ($this->goods->on(array_map(static fn (Place $place): string => $place->getId(), $places)) as $placed) {
            $on[$placed->getPlace()->getId()][] = $placed;
        }
        $cards = $this->cards->of(array_values(array_unique(array_map(static fn (PlacedGoods $placed): string => $placed->getItemId(), array_merge(...array_values($on))))), $locale);

        return array_map(static fn (Place $place): array => [
            'id' => $place->getId(),
            'code' => $place->getCode(),
            'reserve' => $place->isReserve(),
            'goods' => array_map(static fn (PlacedGoods $placed): array => self::card($placed->getItemId(), $cards[$placed->getItemId()] ?? null) + [
                'units' => $placed->getUnits(),
            ], $on[$place->getId()] ?? []),
        ], $places);
    }

    /**
     * @param list<string> $itemIds
     *
     * @return list<array<string, mixed>>
     */
    private function products(array $itemIds, string $locale): array
    {
        $cards = $this->cards->of($itemIds, $locale);
        $forSale = $this->stock->onHandOf($itemIds);
        $sold = $this->waiting->of($itemIds);
        $places = [];
        foreach ($this->goods->of($itemIds) as $placed) {
            $places[$placed->getItemId()][] = [
                'id' => $placed->getPlace()->getId(),
                'code' => $placed->getPlace()->getCode(),
                'reserve' => $placed->getPlace()->isReserve(),
                'units' => $placed->getUnits(),
            ];
        }

        return array_values(array_map(static function (string $itemId, ItemCard $card) use ($forSale, $sold, $places): array {
            $onShelves = array_sum(array_column($places[$itemId] ?? [], 'units'));
            $toSend = $sold[$itemId] ?? 0;

            return self::card($itemId, $card) + [
                'places' => $places[$itemId] ?? [],
                'onShelves' => $onShelves,
                'forSale' => $forSale[$itemId] ?? null,
                'toSend' => $toSend,
                // Null when nobody counts its stock, so nothing says how many there should be.
                'withoutPlace' => isset($forSale[$itemId]) ? $forSale[$itemId] + $toSend - $onShelves : null,
            ];
        }, array_keys($cards), $cards));
    }

    /**
     * @return array{item: string, label: string|null, number: string|null, barcode: string|null, picture: string|null}
     */
    private static function card(string $itemId, ?ItemCard $card): array
    {
        return [
            'item' => $itemId,
            'label' => $card?->label,
            'number' => $card?->articleNumber,
            'barcode' => $card?->barcode,
            'picture' => $card?->picture,
        ];
    }
}
