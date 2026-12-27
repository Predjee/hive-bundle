<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Wish;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Joined;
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
     * @param bool              $asksText whether the visitor writes something for it first, on its page
     */
    public function __construct(
        public string $id,
        public ProductView $product,
        public ProductView $shown,
        public ?SellableItem $item,
        private bool $asksText = false,
    ) {
    }

    public function name(): string
    {
        return Joined::with(' · ', [$this->product->name(), $this->shown->isVariant() ? $this->shown->variantLabel() : '']);
    }

    public function isOrderable(): bool
    {
        return $this->item !== null && ! $this->item->isSoldOut() && ! $this->asksText;
    }
}
