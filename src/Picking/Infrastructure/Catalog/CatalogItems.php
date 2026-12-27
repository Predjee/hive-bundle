<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Catalog;

use Yiggle\Hive\Catalog\Application\Product\ItemCard;
use Yiggle\Hive\Catalog\Application\Product\ItemCardsInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Picking\Application\Items\Item;
use Yiggle\Hive\Picking\Application\Items\ItemsInterface;

/**
 * What our catalogue knows.
 *
 * @internal
 */
final readonly class CatalogItems implements ItemsInterface
{
    public function __construct(
        private ItemCardsInterface $cards,
        private ProductDirectoryInterface $directory,
        private SetPartsInterface $sets,
    ) {
    }

    #[\Override]
    public function of(array $itemIds, string $locale): array
    {
        return array_map(static fn (ItemCard $card): Item => new Item($card->productId, $card->label, $card->articleNumber, $card->barcode, $card->picture), $this->cards->of($itemIds, $locale));
    }

    #[\Override]
    public function partsOf(array $itemIds): array
    {
        return $itemIds === [] ? [] : $this->sets->of($itemIds);
    }

    #[\Override]
    public function gone(array $productIds): array
    {
        return $this->directory->goneForGood($productIds);
    }

    #[\Override]
    public function withNumbers(array $articleNumbers): array
    {
        return $this->directory->itemsWith($articleNumbers);
    }
}
