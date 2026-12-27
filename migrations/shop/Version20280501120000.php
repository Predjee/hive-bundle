<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S50Shop;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of the cart, delivery, prices and parcels.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_shop_cart_lines' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'units' => [Types::INTEGER, []],
                    'seen_cents' => [Types::INTEGER, []],
                    'seen_currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'own_texts' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'cart_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_shop_cart_lines_item' => ['cart_id', 'item_id'],
                ],
                'indexes' => [
                    'idx_b362898d1ad5cdbf' => ['cart_id'],
                ],
                'foreignKeys' => [
                    'fk_b362898d1ad5cdbf' => ['cart_id', 'hive_shop_carts', 'id', 'CASCADE'],
                ],
            ],
            'hive_shop_carts' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'ordered_with' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'ordered_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'buyer_id' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 16,
                            'notnull' => false,
                        ]],
                    'site' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'reminded_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'gift_card_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'token_hash' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'used_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_shop_carts_token' => ['token_hash'],
                ],
                'indexes' => [
                    'hive_shop_carts_used' => ['used_at'],
                    'hive_shop_carts_ordered' => ['ordered_with'],
                ],
            ],
            'hive_shop_delivery_methods' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'names' => [Types::JSON, []],
                    'tax_category' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'rates' => [Types::JSON, []],
                    'position' => [Types::INTEGER, []],
                    'is_active' => [Types::BOOLEAN, []],
                    'before_payment' => [Types::BOOLEAN, []],
                    'shipping_service' => [
                        Types::STRING, [
                            'length' => 50,
                            'notnull' => false,
                        ]],
                    'shipping_option' => [
                        Types::STRING, [
                            'length' => 150,
                            'notnull' => false,
                        ]],
                    'to_pickup_point' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'way' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                ],
                'primary' => ['id'],
            ],
            'hive_shop_fulfilments' => [
                'columns' => [
                    'state' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'tracking_url' => [
                        Types::STRING, [
                            'length' => 2000,
                            'notnull' => false,
                        ]],
                    'changed_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'review_asked_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'method_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'pickup_point' => [
                        Types::STRING, [
                            'length' => 60,
                            'notnull' => false,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'way' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'method' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'before_payment' => [Types::BOOLEAN, []],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['order_id'],
                'unique' => [
                    'hive_shop_fulfilments_submission' => ['submission_uuid'],
                ],
                'indexes' => [
                    'hive_shop_fulfilments_state' => ['state'],
                ],
                'foreignKeys' => [
                    'fk_271cb8f58d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                ],
            ],
            'hive_shop_gift_card_uses' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'move' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'amount_cents' => [Types::INTEGER, []],
                    'moved_at' => [Types::DATETIME_IMMUTABLE, []],
                    'refund_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'card_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_shop_gift_card_uses_order' => ['submission_uuid'],
                    'idx_211efaae4acc9a20' => ['card_id'],
                ],
                'foreignKeys' => [
                    'fk_211efaae4acc9a20' => ['card_id', 'hive_shop_gift_cards', 'id', 'CASCADE'],
                ],
            ],
            'hive_shop_gift_cards' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 24,
                        ]],
                    'amount_cents' => [Types::INTEGER, []],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'valid_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'blocked' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'note' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'mailed_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'made_at' => [Types::DATETIME_IMMUTABLE, []],
                    'email' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'sold_with' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_shop_gift_cards_code' => ['code'],
                ],
                'indexes' => [
                    'hive_shop_gift_cards_order' => ['sold_with'],
                ],
            ],
            'hive_shop_parcel_labels' => [
                'columns' => [
                    'reference' => [
                        Types::STRING, [
                            'length' => 100,
                        ]],
                    'tracking_number' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'mime_type' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                    'content' => [Types::TEXT, []],
                    'state' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'service' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                    'state_at' => [Types::DATETIME_IMMUTABLE, []],
                    'parcel_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['parcel_id'],
                'unique' => [
                    'hive_shop_parcel_labels_reference' => ['service', 'reference'],
                ],
                'foreignKeys' => [
                    'fk_fdf7c272465e670c' => ['parcel_id', 'hive_shop_parcels', 'id', 'CASCADE'],
                ],
            ],
            'hive_shop_parcels' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'contents' => [Types::JSON, []],
                    'sent_at' => [Types::DATETIME_IMMUTABLE, []],
                    'tracking_url' => [
                        Types::STRING, [
                            'length' => 2000,
                            'notnull' => false,
                        ]],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_shop_parcels_submission' => ['submission_uuid', 'sent_at'],
                    'idx_9491d4618d9f6d38' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_9491d4618d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                ],
            ],
            'hive_shop_price_agreements' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'steps' => [Types::JSON, []],
                    'is_active' => [Types::BOOLEAN, []],
                    'name' => [
                        Types::STRING, [
                            'length' => 190,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'group_id' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'scope' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'covered' => [Types::JSON, []],
                ],
                'primary' => ['id'],
            ],
            'hive_shop_prices' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'amount_cents' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'starts_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_shop_prices_product' => ['product_id', 'currency', 'starts_at'],
                ],
            ],
            'hive_shop_promotions' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'names' => [Types::JSON, []],
                    'every_units' => [Types::INTEGER, []],
                    'percent' => [Types::SMALLINT, []],
                    'starts_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'ends_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'is_active' => [Types::BOOLEAN, []],
                    'shown_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'group_id' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'scope' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'covered' => [Types::JSON, []],
                ],
                'primary' => ['id'],
            ],
            'hive_shop_reviews' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'state' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'answer' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'stars' => [Types::SMALLINT, []],
                    'text' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'written_at' => [Types::DATETIME_IMMUTABLE, []],
                    'name' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'email' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 16,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_shop_reviews_once' => ['submission_uuid', 'product_id'],
                ],
                'indexes' => [
                    'hive_shop_reviews_product' => ['product_id', 'state'],
                ],
            ],
            'hive_shop_sales' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'starts_at' => [Types::DATETIME_IMMUTABLE, []],
                    'ends_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'shown_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'percent' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'amount_cents' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_shop_sales_product' => ['product_id', 'starts_at'],
                ],
            ],
            'hive_shop_stock_alerts' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'email' => [
                        Types::STRING, [
                            'length' => 190,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 16,
                        ]],
                    'site' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'asked_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_shop_stock_alerts_once' => ['item_id', 'email'],
                ],
            ],
            'hive_shop_terms' => [
                'columns' => [
                    'tax_category' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'supply_kind' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'withdrawal' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'later_days' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'gift_card' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'text_labels' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'text_length' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'text_required' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['item_id'],
                'indexes' => [
                    'hive_shop_terms_product' => ['product_id'],
                ],
            ],
            'hive_shop_wishes' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'owner' => [
                        Types::STRING, [
                            'length' => 80,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'added_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_shop_wishes_once' => ['owner', 'product_id', 'item_id'],
                ],
                'indexes' => [
                    'hive_shop_wishes_added' => ['added_at'],
                ],
            ],
            'hive_shop_withdrawals' => [
                'columns' => [
                    'settled_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['submission_uuid'],
                'indexes' => [
                    'hive_shop_withdrawals_order' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_99c89f9943793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                    'fk_99c89f998d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                ],
            ],
        ];
    }
}
