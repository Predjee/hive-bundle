<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Shop\Application\Cart\CartOffer;
use Yiggle\Hive\Shop\Application\Cart\CartOffers;
use Yiggle\Hive\Shop\Application\Cart\CartView;

/**
 * What the page of the cart says beside its lines.
 *
 * @internal
 */
final readonly class AroundTheCart
{
    public function __construct(
        private CartOffers $offers,
        private ShownTax $tax,
        private AssistedPrices $assisted,
    ) {
    }

    /**
     * @return array{offers: list<CartOffer>, tax: string|null, groups: array<string, string>, group: string|null}
     */
    public function of(CartView $cart, string $locale): array
    {
        return [
            'offers' => $this->offers->of($cart, $locale),
            'tax' => $this->tax->shown(),
            ...$this->assisted->choice(),
        ];
    }
}
