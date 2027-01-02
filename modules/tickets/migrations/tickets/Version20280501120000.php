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
            'hive_ticket_access' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'times' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'per' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'kind_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'part_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_ticket_access_once' => ['kind_id', 'part_id'],
                ],
                'indexes' => [
                    'idx_7a5c232130602ca9' => ['kind_id'],
                    'idx_7a5c23214ce34bec' => ['part_id'],
                ],
                'foreignKeys' => [
                    'fk_7a5c232130602ca9' => ['kind_id', 'hive_ticket_kinds', 'id', 'CASCADE'],
                    'fk_7a5c23214ce34bec' => ['part_id', 'hive_ticket_parts', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_entries' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'day' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'came_at' => [Types::DATETIME_IMMUTABLE, []],
                    'let_in_by' => [
                        Types::STRING, [
                            'length' => 80,
                            'notnull' => false,
                        ]],
                    'left_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'moved_by' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'turn' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                    'ticket_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'part_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_ticket_entries_turn' => ['ticket_id', 'part_id', 'turn'],
                ],
                'indexes' => [
                    'idx_deb037e700047d2' => ['ticket_id'],
                    'idx_deb037e4ce34bec' => ['part_id'],
                ],
                'foreignKeys' => [
                    'fk_deb037e700047d2' => ['ticket_id', 'hive_tickets', 'id', 'CASCADE'],
                    'fk_deb037e4ce34bec' => ['part_id', 'hive_ticket_parts', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_forms' => [
                'columns' => [
                    'question' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'kind_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['form_uuid'],
                'indexes' => [
                    'idx_14d8d93930602ca9' => ['kind_id'],
                    'idx_14d8d9394034998f' => ['occasion_id'],
                ],
                'foreignKeys' => [
                    'fk_14d8d93930602ca9' => ['kind_id', 'hive_ticket_kinds', 'id', 'SET NULL'],
                    'fk_14d8d9394034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                    'fk_14d8d939455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_ticket_gate_has_machine' => [
                'columns' => [
                    'gate_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'machine_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['gate_id', 'machine_id'],
                'indexes' => [
                    'idx_29183df3897f2cf6' => ['gate_id'],
                    'idx_29183df3f6b75b26' => ['machine_id'],
                ],
                'foreignKeys' => [
                    'fk_29183df3897f2cf6' => ['gate_id', 'hive_ticket_gates', 'id', 'CASCADE'],
                    'fk_29183df3f6b75b26' => ['machine_id', 'hive_ticket_machines', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_gate_phones' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'seen_at' => [Types::DATETIME_IMMUTABLE, []],
                    'name' => [
                        Types::STRING, [
                            'length' => 80,
                        ]],
                    'token_hash' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'connected_at' => [Types::DATETIME_IMMUTABLE, []],
                    'gate_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_ticket_gate_phones_token' => ['token_hash'],
                ],
                'indexes' => [
                    'idx_cbd221c6897f2cf6' => ['gate_id'],
                ],
                'foreignKeys' => [
                    'fk_cbd221c6897f2cf6' => ['gate_id', 'hive_ticket_gates', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_gates' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'round' => [Types::INTEGER, []],
                    'may_sell' => [Types::BOOLEAN, []],
                    'may_block' => [Types::BOOLEAN, []],
                    'opens' => [
                        Types::STRING, [
                            'length' => 160,
                            'notnull' => false,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 80,
                        ]],
                    'works_until' => [Types::DATETIME_IMMUTABLE, []],
                    'part_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_53371004ce34bec' => ['part_id'],
                    'idx_53371004034998f' => ['occasion_id'],
                ],
                'foreignKeys' => [
                    'fk_53371004ce34bec' => ['part_id', 'hive_ticket_parts', 'id', 'SET NULL'],
                    'fk_53371004034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_has_kind' => [
                'columns' => [
                    'ticket_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'kind_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['ticket_id', 'kind_id'],
                'indexes' => [
                    'idx_3a0b1e32700047d2' => ['ticket_id'],
                    'idx_3a0b1e3230602ca9' => ['kind_id'],
                ],
                'foreignKeys' => [
                    'fk_3a0b1e32700047d2' => ['ticket_id', 'hive_tickets', 'id', 'CASCADE'],
                    'fk_3a0b1e3230602ca9' => ['kind_id', 'hive_ticket_kinds', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_has_slot' => [
                'columns' => [
                    'ticket_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'slot_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['ticket_id', 'slot_id'],
                'indexes' => [
                    'idx_adc1828c700047d2' => ['ticket_id'],
                    'idx_adc1828c59e5119c' => ['slot_id'],
                ],
                'foreignKeys' => [
                    'fk_adc1828c700047d2' => ['ticket_id', 'hive_tickets', 'id', 'CASCADE'],
                    'fk_adc1828c59e5119c' => ['slot_id', 'hive_ticket_slots', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_kinds' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'description' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'price_minor' => [Types::BIGINT, []],
                    'places' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'days_valid' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'extra' => [Types::BOOLEAN, []],
                    'needs_ticket' => [Types::BOOLEAN, []],
                    'on_sale' => [Types::BOOLEAN, []],
                    'sale_from' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'sale_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 190,
                        ]],
                    'position' => [Types::SMALLINT, []],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_ddda3094034998f' => ['occasion_id'],
                ],
                'foreignKeys' => [
                    'fk_ddda3094034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_machines' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'seen_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 80,
                        ]],
                    'key_hash' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_ticket_machines_key' => ['key_hash'],
                ],
            ],
            'hive_ticket_news' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'calls_off' => [Types::BOOLEAN, []],
                    'gives_back' => [Types::BOOLEAN, []],
                    'subject' => [
                        Types::STRING, [
                            'length' => 190,
                        ]],
                    'text' => [Types::TEXT, []],
                    'written_at' => [Types::DATETIME_IMMUTABLE, []],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'kind_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'slot_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_99b462564034998f' => ['occasion_id'],
                    'idx_99b4625630602ca9' => ['kind_id'],
                    'idx_99b4625659e5119c' => ['slot_id'],
                ],
                'foreignKeys' => [
                    'fk_99b462564034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                    'fk_99b4625630602ca9' => ['kind_id', 'hive_ticket_kinds', 'id', 'SET NULL'],
                    'fk_99b4625659e5119c' => ['slot_id', 'hive_ticket_slots', 'id', 'SET NULL'],
                ],
            ],
            'hive_ticket_news_receivers' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'told' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'money' => [
                        Types::STRING, [
                            'length' => 10,
                            'notnull' => false,
                        ]],
                    'amount_minor' => [Types::BIGINT, []],
                    'news_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_ticket_news_receivers_once' => ['news_id', 'submission_uuid'],
                ],
                'indexes' => [
                    'idx_a1b05474b5a459a0' => ['news_id'],
                    'idx_a1b0547443793bc9' => ['submission_uuid'],
                ],
                'foreignKeys' => [
                    'fk_a1b05474b5a459a0' => ['news_id', 'hive_ticket_news', 'id', 'CASCADE'],
                    'fk_a1b0547443793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_ticket_occasions' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'place' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'days_ahead' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'change_hours' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'called_off_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'title' => [
                        Types::STRING, [
                            'length' => 190,
                        ]],
                    'most_inside' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'stay_minutes' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
            ],
            'hive_ticket_parts' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'valid_from' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'valid_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'at_chosen_time' => [Types::BOOLEAN, []],
                    'own_times' => [Types::BOOLEAN, []],
                    'minutes_early' => [Types::SMALLINT, []],
                    'goal' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'leaving' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 190,
                        ]],
                    'position' => [Types::SMALLINT, []],
                    'most_inside' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'stay_minutes' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_80a765304034998f' => ['occasion_id'],
                ],
                'foreignKeys' => [
                    'fk_80a765304034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_products' => [
                'columns' => [
                    'item_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'kind_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['item_id'],
                'indexes' => [
                    'idx_ef2923ee30602ca9' => ['kind_id'],
                ],
                'foreignKeys' => [
                    'fk_ef2923ee30602ca9' => ['kind_id', 'hive_ticket_kinds', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_sales' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'amount_minor' => [Types::BIGINT, []],
                    'taken_back_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'quantity' => [Types::SMALLINT, []],
                    'paid_with' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'sold_at' => [Types::DATETIME_IMMUTABLE, []],
                    'sold_by' => [
                        Types::STRING, [
                            'length' => 80,
                            'notnull' => false,
                        ]],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'kind_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_ticket_sales_day' => ['occasion_id', 'sold_at'],
                    'idx_8266b28a4034998f' => ['occasion_id'],
                    'idx_8266b28a30602ca9' => ['kind_id'],
                ],
                'foreignKeys' => [
                    'fk_8266b28a4034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                    'fk_8266b28a30602ca9' => ['kind_id', 'hive_ticket_kinds', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_slots' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'surcharge_minor' => [Types::BIGINT, []],
                    'called_off_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'closed' => [Types::BOOLEAN, []],
                    'by_hand' => [Types::BOOLEAN, []],
                    'starts_at' => [Types::DATETIME_IMMUTABLE, []],
                    'ends_at' => [Types::DATETIME_IMMUTABLE, []],
                    'places' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'planned_as' => [
                        Types::STRING, [
                            'length' => 40,
                            'notnull' => false,
                        ]],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'part_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_ticket_slots_when' => ['occasion_id', 'ends_at'],
                    'idx_2193f71e4034998f' => ['occasion_id'],
                    'idx_2193f71e4ce34bec' => ['part_id'],
                ],
                'foreignKeys' => [
                    'fk_2193f71e4034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                    'fk_2193f71e4ce34bec' => ['part_id', 'hive_ticket_parts', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_time_hours' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'places' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'surcharge_minor' => [Types::BIGINT, []],
                    'weekday' => [Types::SMALLINT, []],
                    'starts' => [
                        Types::STRING, [
                            'length' => 5,
                        ]],
                    'ends' => [
                        Types::STRING, [
                            'length' => 5,
                        ]],
                    'minutes' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'rule_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_6618a246744e0351' => ['rule_id'],
                ],
                'foreignKeys' => [
                    'fk_6618a246744e0351' => ['rule_id', 'hive_ticket_time_rules', 'id', 'CASCADE'],
                ],
            ],
            'hive_ticket_time_rules' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'first_day' => [
                        Types::STRING, [
                            'length' => 10,
                            'notnull' => false,
                        ]],
                    'last_day' => [
                        Types::STRING, [
                            'length' => 10,
                            'notnull' => false,
                        ]],
                    'is_usual' => [Types::BOOLEAN, []],
                    'name' => [
                        Types::STRING, [
                            'length' => 190,
                        ]],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'part_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_659886f74034998f' => ['occasion_id'],
                    'idx_659886f74ce34bec' => ['part_id'],
                ],
                'foreignKeys' => [
                    'fk_659886f74034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                    'fk_659886f74ce34bec' => ['part_id', 'hive_ticket_parts', 'id', 'CASCADE'],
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
                    'made_at' => [Types::DATETIME_IMMUTABLE, []],
                    'holder' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'label' => [
                        Types::STRING, [
                            'length' => 190,
                            'notnull' => false,
                        ]],
                    'worth_minor' => [Types::BIGINT, []],
                    'state' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'place' => [Types::SMALLINT, []],
                    'changed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'time_changed' => [Types::BOOLEAN, []],
                    'occasion_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'called_off_by' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'sale_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'slot_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_tickets_code' => ['code'],
                    'hive_tickets_place' => ['submission_uuid', 'place'],
                ],
                'indexes' => [
                    'hive_tickets_page' => ['occasion_id', 'id'],
                    'hive_tickets_changed' => ['occasion_id', 'changed_at'],
                    'idx_d69de6f04034998f' => ['occasion_id'],
                    'idx_d69de6f0e108fd0d' => ['called_off_by'],
                    'idx_d69de6f04a7e4868' => ['sale_id'],
                    'idx_d69de6f059e5119c' => ['slot_id'],
                    'idx_d69de6f043793bc9' => ['submission_uuid'],
                ],
                'foreignKeys' => [
                    'fk_d69de6f04034998f' => ['occasion_id', 'hive_ticket_occasions', 'id', 'CASCADE'],
                    'fk_d69de6f0e108fd0d' => ['called_off_by', 'hive_ticket_news', 'id', 'SET NULL'],
                    'fk_d69de6f04a7e4868' => ['sale_id', 'hive_ticket_sales', 'id', 'CASCADE'],
                    'fk_d69de6f059e5119c' => ['slot_id', 'hive_ticket_slots', 'id', 'SET NULL'],
                    'fk_d69de6f043793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
        ];
    }
}
