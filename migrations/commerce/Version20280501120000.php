<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S30Commerce;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    private const string STANDARD_LAYOUT_ID = '01980000-0000-7000-8000-000000000001';

    private const string STANDARD_VERSION_ID = '01980000-0000-7000-8000-000000000002';

    /**
     * Written out instead of taken from the code, so this release's migration stores the same version whatever later
     * releases ship as the standard layout.
     */
    private const string STANDARD_DEFINITION = '{"bodyMode":"every_line","style":{"footerText":[]},"zones":{"header_left":[{"block":"hive.document_title","settings":[]}],"header_right":[{"block":"hive.seller","settings":[]}],"address_window":[{"block":"hive.buyer_address","settings":[]}],"details":[{"block":"hive.invoice_details","settings":[]}],"body":[{"block":"hive.lines","settings":[]}],"totals":[{"block":"hive.totals","settings":[]}],"notes":[{"block":"hive.payment_instructions","settings":[]},{"block":"hive.tax_note","settings":[]}]}}';

    private const string STANDARD_BRAND = '{"accent":"#222222","body":{"family":"DejaVu Sans","fallback":"sans-serif","regular":null,"bold":null},"heading":{"family":"DejaVu Sans","fallback":"sans-serif","regular":null,"bold":null}}';

    private const string STANDARD_HASH = '15adccd281383eed17028a2145d6e73bc279c7bd9d79b913a98ec8f3920c84e6';

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of payments, orders, invoices, tax and discounts.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_discount_code_forms' => [
                'columns' => [
                    'code_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['code_uuid', 'form_uuid'],
                'indexes' => [
                    'idx_e351e42de7943a67' => ['code_uuid'],
                    'idx_e351e42d455e54b1' => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_e351e42de7943a67' => ['code_uuid', 'hive_discount_codes', 'uuid', 'CASCADE'],
                    'fk_e351e42d455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_discount_code_series' => [
                'columns' => [
                    'uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 120,
                        ]],
                    'type' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'value' => [Types::INTEGER, []],
                    'valid_from' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'valid_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'active' => [
                        Types::BOOLEAN, [
                            'default' => true,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'prefix' => [
                        Types::STRING, [
                            'length' => 20,
                            'default' => '',
                        ]],
                    'code_length' => [
                        Types::INTEGER, [
                            'default' => 10,
                        ]],
                    'limited_to_forms' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'minimum_minor' => [
                        Types::INTEGER, [
                            'default' => 0,
                        ]],
                    'covers_surcharges' => [
                        Types::BOOLEAN, [
                            'default' => true,
                        ]],
                ],
                'primary' => ['uuid'],
            ],
            'hive_discount_code_series_forms' => [
                'columns' => [
                    'series_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['series_uuid', 'form_uuid'],
                'indexes' => [
                    'idx_f503e1ad3438d164' => ['series_uuid'],
                    'idx_f503e1ad455e54b1' => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_f503e1ad3438d164' => ['series_uuid', 'hive_discount_code_series', 'uuid', 'CASCADE'],
                    'fk_f503e1ad455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_discount_codes' => [
                'columns' => [
                    'uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'type' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'value' => [Types::INTEGER, []],
                    'valid_from' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'valid_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'active' => [
                        Types::BOOLEAN, [
                            'default' => true,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'limited_to_forms' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'minimum_minor' => [
                        Types::INTEGER, [
                            'default' => 0,
                        ]],
                    'covers_surcharges' => [
                        Types::BOOLEAN, [
                            'default' => true,
                        ]],
                    'max_uses' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'uses' => [
                        Types::INTEGER, [
                            'default' => 0,
                        ]],
                    'held_by' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'held_until' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'used_by' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'series_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['uuid'],
                'unique' => [
                    'hive_discount_codes_code' => ['code'],
                ],
                'indexes' => [
                    'idx_e258f0333438d164' => ['series_uuid'],
                ],
                'foreignKeys' => [
                    'fk_e258f0333438d164' => ['series_uuid', 'hive_discount_code_series', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_einvoice_delivery' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'channel' => [
                        Types::STRING, [
                            'length' => 40,
                            'notnull' => false,
                        ]],
                    'recipient' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'message_id' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'status' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'attempts' => [
                        Types::SMALLINT, [
                            'default' => 0,
                        ]],
                    'last_error' => [
                        Types::STRING, [
                            'length' => 1000,
                            'notnull' => false,
                        ]],
                    'by_mail' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'updated_at' => [Types::DATETIME_IMMUTABLE, []],
                    'invoice_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_einvoice_delivery_invoice' => ['invoice_id'],
                ],
                'indexes' => [
                    'hive_einvoice_delivery_message' => ['channel', 'message_id'],
                    'hive_einvoice_delivery_status' => ['status', 'updated_at'],
                ],
            ],
            'hive_form_invoice_settings' => [
                'columns' => [
                    'invoice_mode' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'payment_term_days' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'reminder_days' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['form_uuid'],
                'foreignKeys' => [
                    'fk_43e0a730455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_form_payment_settings' => [
                'columns' => [
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                            'default' => 'EUR',
                        ]],
                    'discount_codes_enabled' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'show_receipt' => [Types::BOOLEAN, []],
                    'buyers' => [
                        Types::STRING, [
                            'length' => 30,
                            'notnull' => false,
                        ]],
                    'sales_region' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'payment_mode' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                    'payment_provider' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'fixed_amount' => [
                        Types::DECIMAL, [
                            'precision' => 10,
                            'scale' => 2,
                            'notnull' => false,
                        ]],
                    'fixed_tax_category' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'fixed_prices_exclude_tax' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'business_transfer_allowed' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'consumer_transfer_allowed' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'transfer_up_to_minor' => [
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
                    'fk_1c0ebf00455e54b1' => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_invoice_layout_versions' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'definition' => [Types::JSON, []],
                    'logo' => [
                        Types::BLOB, [
                            'length' => 16777215,
                            'notnull' => false,
                        ]],
                    'logo_type' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'brand' => [Types::JSON, []],
                    'hash' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'number' => [Types::INTEGER, []],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'created_by' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'layout_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_invoice_layout_versions_number' => ['layout_id', 'number'],
                ],
                'indexes' => [
                    'idx_64a4deb38c22aa1a' => ['layout_id'],
                ],
                'foreignKeys' => [
                    'fk_64a4deb38c22aa1a' => ['layout_id', 'hive_invoice_layouts', 'id', 'RESTRICT'],
                ],
            ],
            'hive_invoice_layouts' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 100,
                        ]],
                    'updated_at' => [Types::DATETIME_IMMUTABLE, []],
                    'current_version_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_7e13c5d29407ee77' => ['current_version_id'],
                ],
                'foreignKeys' => [
                    'fk_7e13c5d29407ee77' => ['current_version_id', 'hive_invoice_layout_versions', 'id', 'RESTRICT'],
                ],
            ],
            'hive_invoice_sequences' => [
                'columns' => [
                    'series' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'number_year' => [Types::INTEGER, []],
                    'last_number' => [Types::INTEGER, []],
                ],
                'primary' => ['series', 'number_year'],
            ],
            'hive_invoices' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'number' => [
                        Types::STRING, [
                            'length' => 32,
                        ]],
                    'issue_key' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'issued_at' => [Types::DATETIME_IMMUTABLE, []],
                    'credited_invoice_number' => [
                        Types::STRING, [
                            'length' => 32,
                            'notnull' => false,
                        ]],
                    'type' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'seller' => [Types::JSON, []],
                    'customer' => [Types::JSON, []],
                    'net_cents' => [Types::INTEGER, []],
                    'tax_cents' => [Types::INTEGER, []],
                    'vat_breakdown' => [Types::JSON, []],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'line_items' => [Types::JSON, []],
                    'total_cents' => [Types::INTEGER, []],
                    'overdue_noticed_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'reminders_sent' => [
                        Types::SMALLINT, [
                            'default' => 0,
                        ]],
                    'issue_date' => [
                        Types::DATE_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'amount_due_cents' => [
                        Types::INTEGER, [
                            'default' => 0,
                        ]],
                    'due_date' => [
                        Types::DATE_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'payment_term_days' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'payment_reference' => [
                        Types::STRING, [
                            'length' => 40,
                            'notnull' => false,
                        ]],
                    'layout_version_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_invoices_number' => ['number'],
                    'hive_invoices_order_issue' => ['order_id', 'issue_key'],
                ],
                'indexes' => [
                    'idx_6dc030f7d1bb3765' => ['layout_version_id'],
                    'idx_6dc030f78d9f6d38' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_6dc030f7d1bb3765' => ['layout_version_id', 'hive_invoice_layout_versions', 'id', 'RESTRICT'],
                    'fk_6dc030f78d9f6d38' => ['order_id', 'hive_orders', 'id', 'SET NULL'],
                ],
            ],
            'hive_order_handovers' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'told_state' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'known_since' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'reference' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'url' => [
                        Types::STRING, [
                            'length' => 2000,
                            'notnull' => false,
                        ]],
                    'attempts' => [Types::INTEGER, []],
                    'problem' => [
                        Types::STRING, [
                            'length' => 1000,
                            'notnull' => false,
                        ]],
                    'again' => [Types::BOOLEAN, []],
                    'system_name' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'next_try_at' => [Types::DATETIME_IMMUTABLE, []],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_order_handovers_system' => ['order_id', 'system_name'],
                ],
                'indexes' => [
                    'hive_order_handovers_reference' => ['system_name', 'reference'],
                    'hive_order_handovers_next_try' => ['next_try_at'],
                    'idx_ff4d3eeb8d9f6d38' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_ff4d3eeb8d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                ],
            ],
            'hive_order_lines' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'discount_share_cents' => [Types::INTEGER, []],
                    'tax_category' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'tax_rate_ppm' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'tax_jurisdiction' => [
                        Types::STRING, [
                            'length' => 32,
                            'notnull' => false,
                        ]],
                    'tax_scheme' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'supply_kind' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'tax_name' => [
                        Types::STRING, [
                            'length' => 30,
                            'notnull' => false,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'kind' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'label' => [Types::TEXT, []],
                    'description' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'group_key' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'group_title' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'item_title' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'article_number' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'quantity' => [Types::INTEGER, []],
                    'unit_price_cents' => [Types::INTEGER, []],
                    'unit_price_includes_tax' => [Types::BOOLEAN, []],
                    'net_cents' => [Types::INTEGER, []],
                    'tax_cents' => [Types::INTEGER, []],
                    'gross_cents' => [Types::INTEGER, []],
                    'source_field' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'source_key' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'source_option' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'item_reference' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'customer_text' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'contents' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_order_lines_item' => ['item_reference'],
                    'idx_7a2316558d9f6d38' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_7a2316558d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                ],
            ],
            'hive_order_received_payments' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'kind' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'amount_cents' => [Types::INTEGER, []],
                    'received_on' => [Types::DATE_IMMUTABLE, []],
                    'recorded_at' => [Types::DATETIME_IMMUTABLE, []],
                    'reason' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_444b64288d9f6d38' => ['order_id'],
                ],
                'foreignKeys' => [
                    'fk_444b64288d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                ],
            ],
            'hive_orders' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'total_cents' => [Types::INTEGER, []],
                    'payment_method' => [
                        Types::STRING, [
                            'length' => 20,
                            'default' => 'online',
                        ]],
                    'placed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'state' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'paid_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'cancelled_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'refunded_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'charged_back_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'paid_by_payment_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'invoice_owed' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'customer_subdivision' => [
                        Types::STRING, [
                            'length' => 3,
                            'notnull' => false,
                        ]],
                    'customer_postal_code' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'customer_country' => [
                        Types::STRING, [
                            'length' => 2,
                            'notnull' => false,
                        ]],
                    'customer_business' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'customer_company_name' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'customer_tax_id' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'customer_tax_id_check' => [
                        Types::STRING, [
                            'length' => 20,
                            'default' => 'not_given',
                        ]],
                    'billing_name' => [
                        Types::STRING, [
                            'length' => 160,
                            'notnull' => false,
                        ]],
                    'billing_street' => [
                        Types::STRING, [
                            'length' => 160,
                            'notnull' => false,
                        ]],
                    'billing_postal_code' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'billing_city' => [
                        Types::STRING, [
                            'length' => 80,
                            'notnull' => false,
                        ]],
                    'billing_reference' => [
                        Types::STRING, [
                            'length' => 100,
                            'notnull' => false,
                        ]],
                    'billing_chamber_of_commerce_number' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'delivery_name' => [
                        Types::STRING, [
                            'length' => 160,
                            'notnull' => false,
                        ]],
                    'delivery_street' => [
                        Types::STRING, [
                            'length' => 160,
                            'notnull' => false,
                        ]],
                    'delivery_postal_code' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'delivery_city' => [
                        Types::STRING, [
                            'length' => 80,
                            'notnull' => false,
                        ]],
                    'delivery_country' => [
                        Types::STRING, [
                            'length' => 2,
                            'notnull' => false,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'uniq_36a038b843793bc9' => ['submission_uuid'],
                ],
                'foreignKeys' => [
                    'fk_36a038b843793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_refunds' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'idempotency_key' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'requested_at' => [Types::DATETIME_IMMUTABLE, []],
                    'releases_places' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'status' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'provider_reference' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'settled_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'sequence' => [Types::INTEGER, []],
                    'amount_cents' => [Types::INTEGER, []],
                    'line_items' => [Types::JSON, []],
                    'order_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'payment_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_refunds_order_key' => ['order_id', 'idempotency_key'],
                    'hive_refunds_order_sequence' => ['order_id', 'sequence'],
                ],
                'indexes' => [
                    'idx_fc3e41dd8d9f6d38' => ['order_id'],
                    'idx_fc3e41dd4c3a3bb' => ['payment_id'],
                ],
                'foreignKeys' => [
                    'fk_fc3e41dd8d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
                    'fk_fc3e41dd4c3a3bb' => ['payment_id', 'hive_submission_payment', 'id', 'CASCADE'],
                ],
            ],
            'hive_shop_settings' => [
                'columns' => [
                    'id' => [Types::INTEGER, []],
                    'time_zone' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'updated_at' => [Types::DATETIME_IMMUTABLE, []],
                    'company_name' => [
                        Types::STRING, [
                            'length' => 120,
                            'notnull' => false,
                        ]],
                    'address' => [
                        Types::STRING, [
                            'length' => 160,
                            'notnull' => false,
                        ]],
                    'postal_code' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'city' => [
                        Types::STRING, [
                            'length' => 80,
                            'notnull' => false,
                        ]],
                    'country' => [
                        Types::STRING, [
                            'length' => 2,
                        ]],
                    'subdivision' => [
                        Types::STRING, [
                            'length' => 3,
                            'notnull' => false,
                        ]],
                    'tax_number' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'chamber_of_commerce_number' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'iban' => [
                        Types::STRING, [
                            'length' => 34,
                            'notnull' => false,
                        ]],
                    'bic' => [
                        Types::STRING, [
                            'length' => 11,
                            'notnull' => false,
                        ]],
                    'domestic_account_number' => [
                        Types::STRING, [
                            'length' => 34,
                            'notnull' => false,
                        ]],
                    'bank_code' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'bank_name' => [
                        Types::STRING, [
                            'length' => 80,
                            'notnull' => false,
                        ]],
                    'payment_term_days' => [Types::INTEGER, []],
                    'payment_reference_scheme' => [
                        Types::STRING, [
                            'length' => 40,
                            'default' => 'rf',
                        ]],
                    'charges_tax' => [Types::BOOLEAN, []],
                    'check_vat_numbers' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'buyers' => [
                        Types::STRING, [
                            'length' => 30,
                            'default' => 'consumers',
                        ]],
                    'sales_region' => [
                        Types::STRING, [
                            'length' => 20,
                            'default' => 'home_country',
                        ]],
                    'above_eu_threshold' => [
                        Types::BOOLEAN, [
                            'notnull' => false,
                        ]],
                    'vat_registrations_outside_eu' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'invoice_prefix' => [
                        Types::STRING, [
                            'length' => 12,
                        ]],
                    'invoice_number_with_year' => [Types::BOOLEAN, []],
                    'invoice_number_digits' => [Types::INTEGER, []],
                    'invoice_email' => [
                        Types::STRING, [
                            'length' => 180,
                            'notnull' => false,
                        ]],
                    'electronic_address' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
            ],
            'hive_submission_payment' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'currency' => [
                        Types::STRING, [
                            'length' => 3,
                        ]],
                    'provider_reference' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'status' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'started_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'paid_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'refunded_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'charged_back_cents' => [
                        Types::INTEGER, [
                            'default' => 0,
                        ]],
                    'charged_back_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'amount_cents' => [Types::INTEGER, []],
                    'provider' => [
                        Types::STRING, [
                            'length' => 50,
                        ]],
                    'submission_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'hive_submission_payment_reference_idx' => ['provider_reference'],
                    'idx_78f54f7543793bc9' => ['submission_uuid'],
                ],
                'foreignKeys' => [
                    'fk_78f54f7543793bc9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                ],
            ],
            'hive_tax_rate_findings' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'official_rates' => [Types::JSON, []],
                    'shop_rate_basis_points' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'country' => [
                        Types::STRING, [
                            'length' => 2,
                        ]],
                    'category' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'kind' => [
                        Types::STRING, [
                            'length' => 30,
                        ]],
                    'applies_on' => [Types::DATE_IMMUTABLE, []],
                    'found_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
            ],
            'hive_tax_rates' => [
                'columns' => [
                    'id' => [
                        Types::INTEGER, [
                            'autoincrement' => true,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'country' => [
                        Types::STRING, [
                            'length' => 2,
                        ]],
                    'category' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'rate_ppm' => [Types::INTEGER, []],
                    'valid_from' => [Types::DATE_IMMUTABLE, []],
                    'created_by' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'indexes' => [
                    'idx_hive_tax_rates_lookup' => ['country', 'category'],
                ],
            ],
        ];
    }

    /**
     * The layout points to its version and the version to its layout, so the layout comes first without one.
     */
    #[\Override]
    protected function fill(): void
    {
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $this->addSql(
            'INSERT INTO hive_invoice_layouts (id, name, updated_at) VALUES (?, ?, ?)',
            [self::STANDARD_LAYOUT_ID, 'Standard', $now],
        );
        $this->addSql(
            'INSERT INTO hive_invoice_layout_versions (id, layout_id, number, definition, brand, hash, created_at) VALUES (?, ?, 1, ?, ?, ?, ?)',
            [self::STANDARD_VERSION_ID, self::STANDARD_LAYOUT_ID, self::STANDARD_DEFINITION, self::STANDARD_BRAND, self::STANDARD_HASH, $now],
        );
        $this->addSql(
            'UPDATE hive_invoice_layouts SET current_version_id = ? WHERE id = ?',
            [self::STANDARD_VERSION_ID, self::STANDARD_LAYOUT_ID],
        );
    }
}
