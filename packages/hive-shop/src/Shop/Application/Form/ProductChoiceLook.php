<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Form;

use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;

/**
 * What a visitor sees of a product as a choice, beside its name: the price and the picture.
 *
 * @internal
 */
final readonly class ProductChoiceLook
{
    public function __construct(
        private MoneyFormatter $money,
        private CatalogImagesInterface $images,
    ) {
    }

    public function give(SourceOption $option, SellableItem $item, string $locale): SourceOption
    {
        // A variant without a picture of its own has its product's.
        $picture = $item->shown->imageIds()[0] ?? $item->product->imageIds()[0] ?? null;

        return $option
            ->withHint($this->money->format($item->price->minor, $item->price->currency, $locale))
            ->withImage($picture === null ? null : $this->images->picture($picture, $locale));
    }
}
