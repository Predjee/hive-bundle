<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * A product without variants or one variant, as it is for sale now.
 *
 * @api
 */
final readonly class SellableItem
{
    private const int MAX_LABEL = 255;

    /**
     * @param ProductView $product the product, also of a variant
     * @param ProductView $shown   the variant, else the product
     * @param int|null    $left    units nobody else is paying for; null when its stock is not counted
     */
    public function __construct(
        public string $id,
        public ProductView $product,
        public ProductView $shown,
        public Money $price,
        public ?int $left = null,
    ) {
    }

    public function isSoldOut(): bool
    {
        return $this->left === 0;
    }

    /**
     * How many of the wanted units can be ordered.
     */
    public function atMost(int $units): int
    {
        return $this->left === null ? $units : min($units, $this->left);
    }

    /**
     * "Classic tee · Red · S".
     */
    public function name(): string
    {
        return implode(' · ', array_filter([$this->product->name(), $this->shown->isVariant() ? $this->shown->variantLabel() : '']));
    }

    /**
     * Its name as an order line or a choice can hold it: at most 255 bytes, without line breaks.
     */
    public function label(): string
    {
        return mb_strcut((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $this->name()), 0, self::MAX_LABEL);
    }
}
