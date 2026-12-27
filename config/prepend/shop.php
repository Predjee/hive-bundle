<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    // Mapped even while the shop is off, so switching it does not make schema tools drop the tables that the bundle
    // migrations create.
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleShop' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Shop/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Shop\Domain\Model',
                ],
            ],
        ],
    ]);

    if (! $builder->hasExtension('sulu_admin')) {
        return;
    }
    $builder->prependExtensionConfig('sulu_admin', [
        'resources' => [
            ShopAdminKeys::RESOURCE_KEY_PROMOTIONS => [
                'routes' => [
                    'list' => 'hive_shop_promotions_list',
                    'detail' => 'hive_shop_promotions_detail',
                ],
            ],
            ShopAdminKeys::RESOURCE_KEY_WANTED => [
                'routes' => [
                    'list' => 'hive_shop_wanted_items',
                ],
            ],
            ShopAdminKeys::RESOURCE_KEY_GIFT_CARDS => [
                'routes' => [
                    'list' => 'hive_shop_gift_cards_list',
                    'detail' => 'hive_shop_gift_cards_detail',
                ],
            ],
            ShopAdminKeys::RESOURCE_KEY_AGREEMENTS => [
                'routes' => [
                    'list' => 'hive_shop_price_agreements_list',
                    'detail' => 'hive_shop_price_agreements_detail',
                ],
            ],
            ShopAdminKeys::RESOURCE_KEY_REVIEWS => [
                'routes' => [
                    'list' => 'hive_shop_reviews_list',
                    'detail' => 'hive_shop_reviews_detail',
                ],
            ],
            ShopAdminKeys::RESOURCE_KEY_DELIVERY => [
                'routes' => [
                    'list' => 'hive_shop_delivery_methods_list',
                    'detail' => 'hive_shop_delivery_methods_detail',
                ],
            ],
        ],
    ]);
};
