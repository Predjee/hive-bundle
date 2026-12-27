<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S70Crm;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of groups, notes and consents of contacts.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_crm_contact_groups' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 100,
                        ]],
                    'conditions' => [Types::JSON, []],
                ],
                'primary' => ['id'],
            ],
            'hive_crm_contact_links' => [
                'columns' => [
                    'contact_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'linked_at' => [Types::DATETIME_IMMUTABLE, []],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['submission_uuid'],
                'indexes' => [
                    'hive_crm_contact_links_contact' => ['contact_id'],
                ],
                'foreignKeys' => [
                    'fk_b2c6b8bf43793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_crm_contact_merges' => [
                'columns' => [
                    'contact_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'into_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'merged_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['contact_id'],
                'indexes' => [
                    'hive_crm_contact_merges_into' => ['into_id'],
                ],
            ],
            'hive_crm_contact_notes' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'due_on' => [
                        Types::DATE_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'assigned_to' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'done_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'contact_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'text' => [Types::TEXT, []],
                    'written_by' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'written_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_crm_contact_notes_contact' => ['contact_id'],
                    'hive_crm_contact_notes_due' => ['due_on', 'done_at'],
                ],
            ],
            'hive_crm_forms_without_contacts' => [
                'columns' => [
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['form_uuid'],
                'foreignKeys' => [
                    'fk_8f753bc3455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_crm_made_contacts' => [
                'columns' => [
                    'contact_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'made_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['contact_id'],
            ],
            'hive_crm_mail_consents' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'withdrawn_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'contact_id' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'words' => [Types::TEXT, []],
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'site' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'given_at' => [Types::DATETIME_IMMUTABLE, []],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_crm_mail_consents_contact' => ['contact_id'],
                    'idx_9563058743793bc9' => ['submission_uuid'],
                ],
                'foreignKeys' => [
                    'fk_9563058743793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'SET NULL'],
                ],
            ],
        ];
    }
}
