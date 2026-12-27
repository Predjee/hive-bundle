<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\PriceStep;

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
     * @param Money       $price   for the visitor; of one unit, or of the units `inUnits()` was asked for
     * @param int|null    $left    units nobody else is paying for; null when its stock is not counted
     */
    public function __construct(
        public string $id,
        public ProductView $product,
        public ProductView $shown,
        public Money $price,
        public ?int $left = null,
        public PriceContext $context = new PriceContext(),
    ) {
    }

    /**
     * The same item at what one unit costs for who orders this many.
     */
    public function inUnits(int $units): self
    {
        $step = array_find(array_reverse($this->context->steps), static fn (PriceStep $step): bool => $step->from <= $units);

        return $step === null ? $this : new self($this->id, $this->product, $this->shown, $step->price, $this->left, $this->context);
    }

    /**
     * What one costs without what makes it cheaper for this visitor; the price itself when nothing does.
     */
    public function usual(): Money
    {
        $usual = $this->context->usual;

        return $usual !== null && $usual->minor > $this->price->minor ? $usual : $this->price;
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
        return Joined::with(' · ', [$this->product->name(), $this->shown->isVariant() ? $this->shown->variantLabel() : '']);
    }

    /**
     * Its name as an order line or a choice can hold it: at most 255 bytes, without line breaks.
     */
    public function label(): string
    {
        return mb_strcut((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $this->name()), 0, self::MAX_LABEL);
    }
}
