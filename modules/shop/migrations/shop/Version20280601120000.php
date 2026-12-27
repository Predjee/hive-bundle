<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S50Shop;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280601120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of what customers send back.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_returns' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'number' => [
                        Types::STRING, [
                            'length' => 40,
                        ]],
                    'state' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'reason' => [
                        Types::STRING, [
                            'length' => 30,
                            'notnull' => false,
                        ]],
                    'note' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'goods' => [Types::JSON, []],
                    'changed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'received_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'origin' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'announced_at' => [Types::DATETIME_IMMUTABLE, []],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_returns_number' => ['number'],
                ],
                'indexes' => [
                    'hive_returns_submission' => ['submission_uuid'],
                    'hive_returns_state' => ['state', 'announced_at'],
                    'idx_9cd37a18d9f6d38' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_9cd37a18d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                ],
            ],
            'hive_return_labels' => [
                'columns' => [
                    'return_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'reference' => [
                        Types::STRING, [
                            'length' => 100,
                        ]],
                    'tracking_url' => [
                        Types::STRING, [
                            'length' => 2000,
                            'notnull' => false,
                        ]],
                    'mime_type' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                    'content' => [Types::TEXT, []],
                    'service' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                ],
                'primary' => ['return_id'],
                'foreignKeys' => [
                    'fk_f77bfa70227416d5' => ['return_id', 'hive_returns', 'id', 'CASCADE'],
                ],
            ],
            'hive_return_settings' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'days' => [Types::INTEGER, []],
                    'on_site' => [Types::BOOLEAN, []],
                    'address' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'instructions' => [Types::JSON, []],
                    'label_service' => [
                        Types::STRING, [
                            'length' => 50,
                            'notnull' => false,
                        ]],
                    'label_option' => [
                        Types::STRING, [
                            'length' => 150,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
            ],
        ];
    }
}
