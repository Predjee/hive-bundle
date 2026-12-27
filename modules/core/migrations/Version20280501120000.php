<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.14 to 1.0, for the tables a site has already: new columns, and the forms of a discount as rows instead of a list in a column.
 * What is new altogether comes with the slice it belongs to.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20280501120000 extends AbstractMigration
{
    private const string PROPERTIES = 'hive_catalog_attributes';

    private const string FORMS = 'hive_forms';

    private const string SUBMISSIONS = 'hive_submission';

    /**
     * Discounts of either kind => the table with their forms, its column for them, and how Doctrine names the keys on both
     * columns.
     */
    private const array DISCOUNTS = [
        'hive_discount_codes' => ['hive_discount_code_forms', 'code_uuid', 'e351e42de7943a67', 'e351e42d455e54b1'],
        'hive_discount_code_series' => ['hive_discount_code_series_forms', 'series_uuid', 'f503e1ad3438d164', 'f503e1ad455e54b1'],
    ];

    /**
     * An integer ends at 21 million, which is little for an order in rupiah or Colombian pesos.
     */
    private const array AMOUNTS = [
        'hive_discount_codes' => ['minimum_minor', 'value'],
        'hive_discount_code_series' => ['minimum_minor', 'value'],
        'hive_form_payment_settings' => ['transfer_up_to_minor'],
        'hive_invoices' => ['amount_due_cents', 'net_cents', 'tax_cents', 'total_cents'],
        'hive_order_lines' => ['discount_share_cents', 'gross_cents', 'net_cents', 'tax_cents', 'unit_price_cents'],
        'hive_order_received_payments' => ['amount_cents'],
        'hive_orders' => ['total_cents'],
        'hive_refunds' => ['amount_cents'],
        'hive_shop_cart_lines' => ['seen_cents'],
        'hive_shop_prices' => ['amount_cents'],
        'hive_shop_sales' => ['amount_cents'],
        'hive_submission' => ['total_amount_cents'],
        'hive_submission_payment' => ['amount_cents', 'charged_back_cents'],
    ];

    private const array CART_BUYER = [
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
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: what changes in the tables of 0.14.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        $this->abortIf($schema->hasTable('fw_forms'), 'fw_forms still exists: earlier migrations have not run.');
        // 0.14 had the tables of every part. Without one of these, the database is not from before 1.0.
        if (array_any([self::FORMS, self::PROPERTIES, 'hive_order_lines', 'hive_shop_fulfilments'], static fn (string $table): bool => ! $schema->hasTable($table))) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }

        $to = $schema;
        if (! $schema->getTable(self::PROPERTIES)->hasColumn('shown')) {
            $to = MigrationSchema::withColumns($to, self::PROPERTIES, [
                'shown' => [
                    Types::BOOLEAN, [
                        'default' => true,
                    ]],
            ]);
        }
        if (! $schema->getTable(self::SUBMISSIONS)->hasColumn('entered_by')) {
            $to = MigrationSchema::withColumns($to, self::SUBMISSIONS, [
                'entered_by' => [
                    Types::INTEGER, [
                        'notnull' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable(self::FORMS)->hasColumn('continue_later')) {
            $to = MigrationSchema::withColumns($to, self::FORMS, [
                'continue_later' => [
                    Types::BOOLEAN, [
                        'default' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable(self::FORMS)->hasColumn('open_from')) {
            $to = MigrationSchema::withColumns($to, self::FORMS, [
                'open_from' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable('hive_shop_fulfilments')->hasColumn('review_asked_at')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_fulfilments', [
                'review_asked_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable('hive_order_lines')->hasIndex('hive_order_lines_item')) {
            $to = MigrationSchema::withKeys($to, 'hive_order_lines', [
                'hive_order_lines_item' => ['item_reference'],
            ], []);
        }
        if (! $schema->getTable('hive_order_lines')->hasColumn('customer_text')) {
            $to = MigrationSchema::withColumns($to, 'hive_order_lines', [
                'customer_text' => [
                    Types::TEXT, [
                        'notnull' => false,
                    ]],
                'contents' => [
                    Types::TEXT, [
                        'notnull' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable('hive_shop_cart_lines')->hasColumn('own_texts')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_cart_lines', [
                'own_texts' => [
                    Types::JSON, [
                        'notnull' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable('hive_shop_terms')->hasColumn('text_labels')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_terms', [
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
            ]);
        }
        if (! $schema->getTable('hive_shop_terms')->hasColumn('gift_card')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_terms', [
                'gift_card' => [
                    Types::BOOLEAN, [
                        'default' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable('hive_shop_delivery_methods')->hasColumn('shipping_service')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_delivery_methods', [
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
            ]);
        }
        if (! $schema->getTable('hive_shop_fulfilments')->hasColumn('method_id')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_fulfilments', [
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
            ]);
        }
        if (! $schema->getTable('hive_shop_carts')->hasColumn('gift_card_id')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_carts', [
                'gift_card_id' => [
                    Types::STRING, [
                        'length' => 36,
                        'notnull' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable('hive_shop_terms')->hasColumn('later_days')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_terms', [
                'later_days' => [
                    Types::SMALLINT, [
                        'notnull' => false,
                    ]],
            ]);
        }
        if (! $schema->getTable('hive_shop_carts')->hasColumn('buyer_id')) {
            $to = MigrationSchema::withColumns($to, 'hive_shop_carts', self::CART_BUYER);
        }
        if (! $schema->getTable(self::FORMS)->hasColumn('changes_waiting')) {
            $to = MigrationSchema::withColumns($to, self::FORMS, [
                'changes_waiting' => [
                    Types::BOOLEAN, [
                        'default' => false,
                    ]],
            ]);
        }
        $discounts = array_filter(array_keys(self::DISCOUNTS), static fn (string $table): bool => $schema->hasTable($table) && $schema->getTable($table)->hasColumn('forms'));
        foreach ($discounts as $table) {
            // Both are there already when an earlier run stopped halfway, on a database that does not undo such changes.
            if (! $schema->getTable($table)->hasColumn('limited_to_forms')) {
                $to = $this->withLimit($to, $table);
            }
            if (! $schema->hasTable(self::DISCOUNTS[$table][0])) {
                $to = $this->withForms($to, $table, $this->tableOptions($schema->getTable($table)));
            }
        }
        foreach (self::AMOUNTS as $table => $columns) {
            $known = $schema->hasTable($table) ? array_values(array_filter($columns, $schema->getTable($table)->hasColumn(...))) : [];
            $to = $known === [] ? $to : MigrationSchema::withType($to, $table, $known, Types::BIGINT);
        }
        $this->change($schema, $to);

        $without = $to;
        foreach ($discounts as $table) {
            $this->moveForms($table);
            $without = MigrationSchema::withoutColumns($without, $table, ['forms']);
        }
        $this->change($to, $without);
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('1.0 cannot be folded back into 0.14; restore a database backup instead.');
    }

    private function change(Schema $from, Schema $to): void
    {
        foreach (MigrationSchema::diffSql($this->connection->createSchemaManager(), $this->platform, $from, $to) as $sql) {
            $this->addSql($sql);
        }
    }

    /**
     * @param key-of<self::DISCOUNTS> $table
     */
    private function withLimit(Schema $schema, string $table): Schema
    {
        return MigrationSchema::withColumns($schema, $table, [
            'limited_to_forms' => [
                Types::BOOLEAN, [
                    'default' => false,
                ]],
        ]);
    }

    /**
     * @param key-of<self::DISCOUNTS> $table
     * @param array<string, mixed> $options
     */
    private function withForms(Schema $schema, string $table, array $options): Schema
    {
        [$join, $column, $discountKey, $formKey] = self::DISCOUNTS[$table];

        return MigrationSchema::withTables($schema, [
            $join => [
                'columns' => [
                    $column => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'form_uuid' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => [$column, 'form_uuid'],
                'indexes' => [
                    'idx_' . $discountKey => [$column],
                    'idx_' . $formKey => ['form_uuid'],
                ],
                'foreignKeys' => [
                    'fk_' . $discountKey => [$column, $table, 'uuid', 'CASCADE'],
                    'fk_' . $formKey => ['form_uuid', 'hive_forms', 'uuid', 'CASCADE'],
                ],
            ],
        ], $options);
    }

    /**
     * A form that is gone leaves no row, but the discount stays limited, so it does not start to count everywhere.
     *
     * @param key-of<self::DISCOUNTS> $table
     */
    private function moveForms(string $table): void
    {
        [$join, $column] = self::DISCOUNTS[$table];
        $known = array_flip($this->connection->fetchFirstColumn('SELECT uuid FROM hive_forms'));
        $this->addSql('DELETE FROM ' . $join);
        foreach ($this->connection->fetchAllKeyValue('SELECT uuid, forms FROM ' . $table) as $uuid => $json) {
            $forms = json_decode((string) $json, true);
            if (! \is_array($forms) || $forms === []) {
                continue;
            }
            $this->addSql('UPDATE ' . $table . ' SET limited_to_forms = ? WHERE uuid = ?', [true, $uuid], [Types::BOOLEAN, Types::STRING]);
            foreach (array_unique(array_filter($forms, static fn (mixed $form): bool => \is_string($form) && isset($known[$form]))) as $form) {
                $this->addSql('INSERT INTO ' . $join . ' (' . $column . ', form_uuid) VALUES (?, ?)', [$uuid, $form]);
            }
        }
    }

    /**
     * The charset and collation of the bundle's other tables, so they compare alike.
     *
     * @return array<string, mixed>
     */
    private function tableOptions(Table $like): array
    {
        $options = $this->connection->createSchemaManager()->createSchemaConfig()->getDefaultTableOptions();
        foreach (['charset', 'collation'] as $option) {
            if ($like->hasOption($option)) {
                $options[$option] = $like->getOption($option);
            }
        }

        return $options;
    }
}
