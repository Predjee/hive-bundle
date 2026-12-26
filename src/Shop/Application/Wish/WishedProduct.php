<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Wish;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;

/**
 * @api
 */
final readonly class WishedProduct
{
    /**
     * @param string            $id    of this line on the list, to remove it with
     * @param ProductView       $shown the variant, or the product when none was chosen
     * @param SellableItem|null $item  what can be ordered at once; null when a variant has to be chosen first or it is not for sale
     */
    public function __construct(
        public string $id,
        public ProductView $product,
        public ProductView $shown,
        public ?SellableItem $item,
    ) {
    }

    public function name(): string
    {
        return implode(' · ', array_filter([$this->product->name(), $this->shown->isVariant() ? $this->shown->variantLabel() : '']));
    }

    public function isOrderable(): bool
    {
        return $this->item !== null && ! $this->item->isSoldOut();
    }
}
