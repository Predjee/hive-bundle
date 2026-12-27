<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Shop\Application\Cart\CartOffer;
use Yiggle\Hive\Shop\Application\Cart\CartOffers;
use Yiggle\Hive\Shop\Application\Cart\CartView;
use Yiggle\Hive\Shop\Application\GiftCard\CartGiftCards;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;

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
        private CartGiftCards $giftCards,
    ) {
    }

    /**
     * @return array{offers: list<CartOffer>, tax: string|null, groups: array<string, string>, group: string|null, giftCards: bool, giftCard: GiftCard|null}
     */
    public function of(CartView $cart, string $locale, ?string $token): array
    {
        return [
            'offers' => $this->offers->of($cart, $locale),
            'tax' => $this->tax->shown(),
            ...$this->assisted->choice(),
            'giftCards' => $this->giftCards->areTaken($locale),
            'giftCard' => $this->giftCards->of($token),
        ];
    }
}
