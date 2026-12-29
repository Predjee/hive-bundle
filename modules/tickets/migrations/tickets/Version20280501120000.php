<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S65Tickets;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of tickets.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_ticket_entries' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'slot' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'came_at' => [Types::DATETIME_IMMUTABLE, []],
                    'let_in_by' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'ticket_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_ticket_entries_slot' => ['ticket_id', 'slot'],
                ],
                'indexes' => [
                    'idx_deb037e700047d2' => ['ticket_id'],
                ],
                'foreignKeys' => [
                    'fk_deb037e700047d2' => ['ticket_id', 'hive_tickets', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_terms' => [
                'columns' => [
                    'question' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'entry_rule' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'valid_from' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'valid_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'goal' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['form_uuid'],
                'foreignKeys' => [
                    'fk_6145fdbf455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_tickets' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 19,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'holder' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'kind' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'state' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'place' => [Types::SMALLINT, []],
                    'changed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_tickets_code' => ['code'],
                    'hive_tickets_place' => ['submission_uuid', 'place'],
                ],
                'indexes' => [
                    'idx_d69de6f043793bc9' => ['submission_uuid'],
                    'hive_tickets_form' => ['form_uuid', 'changed_at'],
                ],
                'foreignKeys' => [
                    'fk_d69de6f043793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
        ];
    }
}
