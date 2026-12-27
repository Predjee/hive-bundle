<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S60Picking;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of order picking.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_picking_goods' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'position' => [Types::SMALLINT, []],
                    'product' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'label' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'article_number' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'barcode' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'picture' => [
                        Types::STRING, [
                            'length' => 500,
                            'notnull' => false,
                        ]],
                    'place' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'picked' => [Types::INTEGER, []],
                    'short' => [Types::BOOLEAN, []],
                    'line_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'units' => [Types::INTEGER, []],
                    'per_unit' => [Types::INTEGER, []],
                    'customer_text' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'pick_order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_a3140290a51c5fd7' => ['pick_order_id'],
                ],
                'foreignKeys' => [
                    'fk_a3140290a51c5fd7' => ['pick_order_id', 'hive_picking_orders', 'id', 'CASCADE'],
                ],
            ],
            'hive_picking_orders' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'open_order_id' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'box' => [Types::SMALLINT, []],
                    'round_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 100,
                        ]],
                    'reference' => [
                        Types::STRING, [
                            'length' => 60,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_picking_orders_open' => ['open_order_id'],
                ],
                'indexes' => [
                    'idx_50594564a6005ca0' => ['round_id'],
                    'hive_picking_orders_order' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_50594564a6005ca0' => ['round_id', 'hive_picking_rounds', 'id', 'CASCADE'],
                ],
            ],
            'hive_picking_rounds' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'finished_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'picker_id' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'started_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_picking_rounds_finished' => ['finished_at'],
                ],
            ],
            'hive_picking_shelf_places' => [
                'columns' => [
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'place' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                ],
                'primary' => ['item_id'],
                'indexes' => [
                    'hive_picking_shelf_places_product' => ['product_id'],
                ],
            ],
        ];
    }
}
