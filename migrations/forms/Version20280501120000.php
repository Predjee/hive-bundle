<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S20Forms;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of forms and what people send with them.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_fields' => [
                'columns' => [
                    'uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'label' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'type' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'config' => [Types::JSON, []],
                ],
                'primary' => ['uuid'],
            ],
            'hive_form_brand' => [
                'columns' => [
                    'primary_color' => [
                        Types::STRING, [
                            'length' => 7,
                            'notnull' => false,
                        ]],
                    'logo_media_id' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['form_uuid'],
                'foreignKeys' => [
                    'fk_45d65ea4455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_form_definitions' => [
                'columns' => [
                    'hash' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'definition' => [Types::JSON, []],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'reconstructed' => [Types::BOOLEAN, []],
                ],
                'primary' => ['hash'],
                'indexes' => [
                    'idx_hive_form_definitions_form' => ['form_uuid'],
                ],
            ],
            'hive_form_versions' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'definition' => [Types::JSON, []],
                    'number' => [Types::INTEGER, []],
                    'published_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'published_by' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'uniq_hive_form_versions_number' => ['form_uuid', 'number'],
                ],
                'indexes' => [
                    'idx_ae91a728455e54b1' => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_ae91a728455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_forms' => [
                'columns' => [
                    'uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'title' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'webhooks' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'revision' => [Types::INTEGER, []],
                    'kind' => [
                        Types::STRING, [
                            'length' => 64,
                            'default' => 'form',
                        ]],
                    'render_variant' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                    'trashed_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'published' => [
                        Types::BOOLEAN, [
                            'default' => true,
                        ]],
                    'changes_waiting' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                            'notnull' => false,
                        ]],
                    'captcha_enabled' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'show_summary' => [Types::BOOLEAN, []],
                    'follow_up' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'retention_months' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'continue_later' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'from_email' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'from_name' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'status_mails' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'mail_branding' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'receivers' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'subject' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'mail_text_admin' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'admin_mail_mode' => [
                        Types::STRING, [
                            'length' => 20,
                            'default' => 'per_submission',
                        ]],
                    'include_form_copy_in_admin_mail' => [
                        Types::BOOLEAN, [
                            'default' => true,
                        ]],
                    'include_receipt_in_admin_mail' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'customer_email_to_field' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'customer_subject' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'mail_text_customer' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'customer_text_blocks' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'disable_customer_mails' => [Types::BOOLEAN, []],
                    'include_form_copy_in_customer_mail' => [Types::BOOLEAN, []],
                    'include_receipt_in_customer_mail' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'max_registrations' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'open_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'closed_message' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'place_per_row_of' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'open_from' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'submit_label' => [
                        Types::STRING, [
                            'length' => 150,
                            'notnull' => false,
                        ]],
                    'success_title' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'success_text' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'success_link' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'payment_pending_title' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'payment_pending_text' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'payment_failed_title' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'payment_failed_text' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['uuid'],
            ],
            'hive_reservations' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'item_reference' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'quantity' => [Types::INTEGER, []],
                    'state' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'expires_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'released_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'over_limit' => [
                        Types::INTEGER, [
                            'default' => 0,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_reservations_submission_item' => ['submission_uuid', 'item_reference'],
                ],
                'indexes' => [
                    'hive_reservations_item_state' => ['item_reference', 'state'],
                    'idx_c19a037c43793bc9' => ['submission_uuid'],
                ],
                'foreignKeys' => [
                    'fk_c19a037c43793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_saved_answers' => [
                'columns' => [
                    'hash' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'sealed' => [Types::TEXT, []],
                    'expires_at' => [Types::DATETIME_IMMUTABLE, []],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['hash'],
                'indexes' => [
                    'hive_saved_answers_expires' => ['expires_at'],
                    'idx_dca66b2f455e54b1' => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_dca66b2f455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_sent_digests' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'sent_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'digest_date' => [Types::DATE_IMMUTABLE, []],
                    'claimed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_sent_digest_unique' => ['form_uuid', 'digest_date'],
                ],
                'indexes' => [
                    'idx_85329951455e54b1' => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_85329951455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_sent_notifications' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'sent_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'type' => [
                        Types::STRING, [
                            'length' => 40,
                        ]],
                    'claimed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_sent_notification_unique' => ['submission_uuid', 'type'],
                ],
                'indexes' => [
                    'idx_718a209243793bc9' => ['submission_uuid'],
                ],
                'foreignKeys' => [
                    'fk_718a209243793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_step_fields' => [
                'columns' => [
                    'uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'required' => [Types::BOOLEAN, []],
                    'overrides' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'include_in_admin_mail' => [Types::BOOLEAN, []],
                    'include_in_customer_mail' => [Types::BOOLEAN, []],
                    'width' => [Types::INTEGER, []],
                    'base_price' => [
                        Types::DECIMAL, [
                            'precision' => 10,
                            'scale' => 2,
                            'notnull' => false,
                        ]],
                    'conditions' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'step_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'field_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['uuid'],
                'unique' => [
                    'uniq_e547c0ccc2b3391c' => ['field_uuid'],
                ],
                'indexes' => [
                    'idx_e547c0cc9fe9cdf7' => ['step_uuid'],
                ],
                'foreignKeys' => [
                    'fk_e547c0cc9fe9cdf7' => ['step_uuid', 'hive_steps', 'uuid', 'CASCADE'],
                    'fk_e547c0ccc2b3391c' => ['field_uuid', 'hive_fields', 'uuid', 'RESTRICT'],
                ],
            ],
            'hive_steps' => [
                'columns' => [
                    'uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'title' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'step_instruction' => [Types::TEXT, []],
                    'conditions' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'kind_step' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['uuid'],
                'indexes' => [
                    'idx_6d13a715455e54b1' => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_6d13a715455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_submission' => [
                'columns' => [
                    'uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'reference' => [
                        Types::STRING, [
                            'length' => 9,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'return_url' => [
                        Types::STRING, [
                            'length' => 2048,
                            'notnull' => false,
                        ]],
                    'entered_by' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'data' => [Types::JSON, []],
                    'search_text' => [Types::TEXT, []],
                    'answer_keys' => [Types::TEXT, []],
                    'status' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'completed_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'hold_started_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'total_amount_cents' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                            'default' => 'EUR',
                        ]],
                    'handled_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'internal_note' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'definition_hash' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['uuid'],
                'unique' => [
                    'hive_submission_reference' => ['reference'],
                ],
                'indexes' => [
                    'idx_1c659cc44069d6c' => ['definition_hash'],
                    'idx_1c659cc455e54b1' => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_1c659cc44069d6c' => ['definition_hash', 'hive_form_definitions', 'hash', 'RESTRICT'],
                    'fk_1c659cc455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_webhook_attempts' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'attempted_at' => [Types::DATETIME_IMMUTABLE, []],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'webhook_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'event' => [
                        Types::STRING, [
                            'length' => 40,
                        ]],
                    'url' => [
                        Types::STRING, [
                            'length' => 2048,
                        ]],
                    'status_code' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'error' => [
                        Types::STRING, [
                            'length' => 500,
                            'notnull' => false,
                        ]],
                    'duration_ms' => [Types::INTEGER, []],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_webhook_attempts_form' => ['form_uuid', 'attempted_at'],
                ],
            ],
        ];
    }
}
