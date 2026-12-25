<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys of what the shop shows.
 *
 * @internal
 */
final readonly class ShopThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'shop_price' => 'hive-shop-price',
        'shop_price_amount' => 'hive-shop-price__amount',
        'shop_price_before' => 'hive-shop-price__before',
        'shop_price_note' => 'hive-shop-price__note',
        'shop_order' => 'hive-shop-order',
        'shop_order_units' => 'hive-shop-order__units',
        'shop_order_button' => 'hive-shop-order__button',
        'shop_order_hint' => 'hive-shop-order__hint',
        'shop_added' => 'hive-shop-order__added',
        'shop_notice' => 'hive-shop-notice',
        'cart' => 'hive-cart',
        'cart_frame' => 'hive-cart__frame',
        'cart_form' => 'hive-cart__form',
        'cart_lines' => 'hive-cart__lines',
        'cart_line' => 'hive-cart__line',
        'cart_picture' => 'hive-cart__picture',
        'cart_item' => 'hive-cart__item',
        'cart_name' => 'hive-cart__name',
        'cart_unit_price' => 'hive-cart__unit-price',
        'cart_note' => 'hive-cart__note',
        'cart_units' => 'hive-cart__units',
        'cart_line_total' => 'hive-cart__line-total',
        'cart_remove' => 'hive-cart__remove',
        'cart_update' => 'hive-cart__update',
        'cart_summary' => 'hive-cart__summary',
        'cart_total' => 'hive-cart__total',
        'cart_checkout' => 'hive-cart__checkout',
        'checkout' => 'hive-checkout',
        'cart_link' => 'hive-cart-link',
        'cart_link_count' => 'hive-cart-link__count',
        'withdrawal_link' => 'hive-withdrawal-link',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
