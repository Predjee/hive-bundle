<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin;

/**
 * @internal
 */
final class ShopAdminKeys
{
    public const string RESOURCE_KEY_DELIVERY = 'hive_shop_delivery_methods';

    public const string RESOURCE_KEY_AGREEMENTS = 'hive_shop_price_agreements';

    public const string AGREEMENTS_LIST_VIEW = 'yiggle_hive.shop.agreements';

    public const string NAVIGATION_AGREEMENTS = 'yiggle_hive.shop.agreement.navigation';

    /**
     * No group, so none is stored; Sulu does not show a choice without a name as chosen.
     */
    public const string AGREEMENT_WITH_EVERYBODY = 'everybody';

    public const string RESOURCE_KEY_WANTED = 'hive_shop_wanted';

    public const string WANTED_LIST_VIEW = 'yiggle_hive.shop.wanted';

    public const string NAVIGATION_WANTED = 'yiggle_hive.shop.wanted.navigation';

    public const string RESOURCE_KEY_GIFT_CARDS = 'hive_shop_gift_cards';

    public const string GIFT_CARDS_LIST_VIEW = 'yiggle_hive.shop.gift_cards';

    public const string NAVIGATION_GIFT_CARDS = 'yiggle_hive.shop.gift_card.navigation';

    public const string RESOURCE_KEY_PROMOTIONS = 'hive_shop_promotions';

    public const string PROMOTIONS_LIST_VIEW = 'yiggle_hive.shop.promotions';

    public const string NAVIGATION_PROMOTIONS = 'yiggle_hive.shop.promotion.navigation';

    public const string RESOURCE_KEY_REVIEWS = 'hive_shop_reviews';

    public const string REVIEWS_LIST_VIEW = 'yiggle_hive.shop.reviews';

    public const string NAVIGATION_REVIEWS = 'yiggle_hive.shop.review.navigation';

    public const string RESOURCE_KEY_ORDERS = 'hive_shop_orders';

    public const string ORDERS_VIEW = 'yiggle_hive.shop.orders';

    public const string ORDERS_VIEW_TYPE = 'yiggle_hive.orders_workspace';

    public const string NAVIGATION_ORDERS = 'yiggle_hive.shop.orders.navigation';

    public const string DELIVERY_LIST_VIEW = 'yiggle_hive.shop.delivery';

    public const string NAVIGATION_DELIVERY = 'yiggle_hive.shop.delivery.navigation';

    /**
     * No tax category, so none is stored; Sulu does not show a choice without a name as chosen.
     */
    public const string DELIVERY_TAX_AS_GOODS = 'as_goods';

    /**
     * No shipping service, so none is stored.
     */
    public const string SHIPPING_BY_HAND = 'by_hand';

    private function __construct()
    {
    }
}
