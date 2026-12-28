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
        'shop_order' => 'hive-shop-order',
        'shop_order_units' => 'hive-shop-order__units',
        'shop_added' => 'hive-shop-order__added',
        'shop_notice' => 'hive-shop-notice',
        'stock_alert' => 'hive-stock-alert',
        'stock_alert_row' => 'hive-stock-alert__row',
        'wish' => 'hive-wish',
        'wish_button' => 'hive-wish__button',
        'wish_actions' => 'hive-wish__actions',
        'wishes' => 'hive-wishes',
        'stars' => 'hive-stars',
        'rating' => 'hive-rating',
        'reviews' => 'hive-reviews',
        'reviews_title' => 'hive-reviews__title',
        'reviews_list' => 'hive-reviews__list',
        'review' => 'hive-review',
        'review_who' => 'hive-review__who',
        'review_answer' => 'hive-review__answer',
        'downloads' => 'hive-downloads',
        'download_files' => 'hive-downloads__files',
        'download_file' => 'hive-downloads__file',
        'review_form' => 'hive-review-form',
        'review_stars' => 'hive-review-form__stars',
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
        'cart_gain' => 'hive-cart__gain',
        'cart_one_short' => 'hive-cart__one-short',
        'cart_prices_of' => 'hive-cart__prices-of',
        'cart_units' => 'hive-cart__units',
        'cart_line_total' => 'hive-cart__line-total',
        'cart_remove' => 'hive-cart__remove',
        'cart_update' => 'hive-cart__update',
        'cart_summary' => 'hive-cart__summary',
        'cart_total' => 'hive-cart__total',
        'cart_checkout' => 'hive-cart__checkout',
        'bought_separately' => 'hive-bought-separately',
        'cart_text' => 'hive-cart__text',
        'cart_texts' => 'hive-cart__texts',
        'cart_own_texts' => 'hive-cart__own-texts',
        'shop_order_text' => 'hive-shop-order__text',
        'shop_order_texts' => 'hive-shop-order__texts',
        'cart_later' => 'hive-cart__later',
        'cart_link_button' => 'hive-cart__link-button',
        'cart_offers' => 'hive-cart__offers',
        'cart_offers_title' => 'hive-cart__offers-title',
        'cart_offers_list' => 'hive-cart__offers-list',
        'cart_offer' => 'hive-cart__offer',
        'cart_offer_button' => 'hive-cart__offer-button',
        'checkout' => 'hive-checkout',
        'cart_link' => 'hive-cart-link',
        'cart_link_count' => 'hive-cart-link__count',
        'cart_withdrawal' => 'hive-cart__withdrawal',
        'withdrawal_link' => 'hive-withdrawal-link',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
