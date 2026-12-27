<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S65Warehouse;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of places in the warehouse and what lies there.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_warehouse_goods' => [
                'columns' => [
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'units' => [Types::INTEGER, []],
                    'place_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['place_id', 'item_id'],
                'indexes' => [
                    'hive_warehouse_goods_item' => ['item_id'],
                    'idx_5df840d5da6a219' => ['place_id'],
                ],
                'foreignKeys' => [
                    'fk_5df840d5da6a219' => ['place_id', 'hive_warehouse_places', 'id', 'CASCADE'],
                ],
            ],
            'hive_warehouse_moves' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'moved_at' => [Types::DATETIME_IMMUTABLE, []],
                    'moved_by' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'reference' => [
                        Types::STRING, [
                            'length' => 60,
                            'notnull' => false,
                        ]],
                    'kind' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'units' => [Types::INTEGER, []],
                    'from_code' => [
                        Types::STRING, [
                            'length' => 40,
                            'notnull' => false,
                        ]],
                    'to_code' => [
                        Types::STRING, [
                            'length' => 40,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_warehouse_moves_item' => ['item_id', 'moved_at'],
                    'hive_warehouse_moves_order' => ['order_id'],
                ],
            ],
            'hive_warehouse_places' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 40,
                        ]],
                    'sort_key' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'is_reserve' => [Types::BOOLEAN, []],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_warehouse_places_code' => ['code'],
                ],
                'indexes' => [
                    'hive_warehouse_places_sort' => ['sort_key'],
                ],
            ],
        ];
    }
}
