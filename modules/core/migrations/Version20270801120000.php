<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.9 to 0.10 in one migration, as every release ships at most one: the shop gets its prices and what
 * its products are for VAT.
 *
 * Each step checks the schema it changes, so a database part-way through runs the rest.
 *
 * @phpstan-import-type ColumnSpec from MigrationSchema
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20270801120000 extends AbstractMigration
{
    private const string FORMS = 'hive_forms';

    private const string ORDERS = 'hive_orders';

    private const array DISCOUNTS = ['hive_discount_codes', 'hive_discount_code_series'];

    private const string PAYMENT_SETTINGS = 'hive_form_payment_settings';

    private const array UUID = [
        Types::STRING, [
            'length' => 36,
        ]];

    private const array OPTIONAL_CODE = [
        Types::STRING, [
            'length' => 20,
            'notnull' => false,
        ]];

    /**
     * @var array<string, TableSpec>
     */
    private const array SHOP_TABLES = [
        'hive_shop_withdrawals' => [
            'columns' => [
                'submission_uuid' => self::UUID,
                'order_id' => self::UUID,
                'settled_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['submission_uuid'],
            'indexes' => [
                'hive_shop_withdrawals_order' => ['order_id'],
            ],
            'foreignKeys' => [
                'FK_99C89F9943793BC9' => ['submission_uuid', 'hive_submission', 'uuid', 'CASCADE'],
                'FK_99C89F998D9F6D38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
            ],
        ],
        'hive_shop_fulfilments' => [
            'columns' => [
                'order_id' => self::UUID,
                'submission_uuid' => self::UUID,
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
            ],
            'primary' => ['order_id'],
            'unique' => [
                'hive_shop_fulfilments_submission' => ['submission_uuid'],
            ],
            'indexes' => [
                'hive_shop_fulfilments_state' => ['state'],
            ],
            'foreignKeys' => [
                'FK_271CB8F58D9F6D38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
            ],
        ],
        'hive_shop_delivery_methods' => [
            'columns' => [
                'id' => self::UUID,
                'names' => [Types::JSON, []],
                'way' => [
                    Types::STRING, [
                        'length' => 20,
                    ]],
                'tax_category' => self::OPTIONAL_CODE,
                'currency' => [
                    Types::STRING, [
                        'length' => 3,
                    ]],
                'rates' => [Types::JSON, []],
                'position' => [Types::INTEGER, []],
                'is_active' => [Types::BOOLEAN, []],
                'before_payment' => [Types::BOOLEAN, []],
            ],
            'primary' => ['id'],
        ],
        'hive_shop_prices' => [
            'columns' => [
                'id' => self::UUID,
                'product_id' => self::UUID,
                'item_id' => self::UUID,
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
        'hive_shop_terms' => [
            'columns' => [
                'item_id' => self::UUID,
                'product_id' => self::UUID,
                'tax_category' => self::OPTIONAL_CODE,
                'supply_kind' => self::OPTIONAL_CODE,
                'withdrawal' => self::OPTIONAL_CODE,
            ],
            'primary' => ['item_id'],
            'indexes' => [
                'hive_shop_terms_product' => ['product_id'],
            ],
        ],
        'hive_shop_carts' => [
            'columns' => [
                'id' => self::UUID,
                'token_hash' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'used_at' => [Types::DATETIME_IMMUTABLE, []],
                'ordered_with' => [
                    Types::STRING, [
                        'length' => 36,
                        'notnull' => false,
                    ]],
                'ordered_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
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
        'hive_shop_cart_lines' => [
            'columns' => [
                'id' => self::UUID,
                'cart_id' => self::UUID,
                'product_id' => self::UUID,
                'item_id' => self::UUID,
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
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_shop_cart_lines_item' => ['cart_id', 'item_id'],
            ],
            'indexes' => [
                'IDX_B362898D1AD5CDBF' => ['cart_id'],
            ],
            'foreignKeys' => [
                'FK_B362898D1AD5CDBF' => ['cart_id', 'hive_shop_carts', 'id', 'CASCADE'],
            ],
        ],
    ];

    /**
     * @var array<non-empty-string, ColumnSpec>
     */
    private const array ORDER_DELIVERY_COLUMNS = [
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
    ];

    /**
     * @var array<non-empty-string, ColumnSpec>
     */
    private const array PAYMENT_COLUMNS = [
        'consumer_transfer_allowed' => [
            Types::BOOLEAN, [
                'default' => false,
            ]],
        'transfer_up_to_minor' => [
            Types::INTEGER, [
                'notnull' => false,
            ]],
    ];

    /**
     * Of single codes and of series alike.
     *
     * @var array<non-empty-string, ColumnSpec>
     */
    private const array DISCOUNT_COLUMNS = [
        'minimum_minor' => [
            Types::INTEGER, [
                'default' => 0,
            ]],
        'covers_surcharges' => [
            Types::BOOLEAN, [
                'default' => true,
            ]],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.10: the shop.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (MigrationSchema::startsAtOne($schema, 'fw_forms')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $this->abortIf(! $schema->hasTable(self::FORMS), self::FORMS . ' does not exist: earlier migrations have not run.');

        $missing = array_filter(self::SHOP_TABLES, static fn (string $table): bool => ! $schema->hasTable($table), \ARRAY_FILTER_USE_KEY);
        $to = $missing === [] ? $schema : MigrationSchema::withTables($schema, $missing, $this->tableOptions($schema->getTable(self::FORMS)));
        if (! $schema->getTable(self::ORDERS)->hasColumn('delivery_street')) {
            $to = MigrationSchema::withColumns($to, self::ORDERS, self::ORDER_DELIVERY_COLUMNS);
        }
        if ($schema->hasTable(self::PAYMENT_SETTINGS) && ! $schema->getTable(self::PAYMENT_SETTINGS)->hasColumn('consumer_transfer_allowed')) {
            $to = MigrationSchema::withColumns($to, self::PAYMENT_SETTINGS, self::PAYMENT_COLUMNS);
        }
        foreach (self::DISCOUNTS as $table) {
            if ($schema->hasTable($table) && ! $schema->getTable($table)->hasColumn('minimum_minor')) {
                $to = MigrationSchema::withColumns($to, $table, self::DISCOUNT_COLUMNS);
            }
        }
        $this->migrateTo($schema, $to);
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.10 cannot be folded back into 0.9; restore a database backup instead.');
    }

    private function migrateTo(Schema $from, Schema $to): void
    {
        foreach (MigrationSchema::diffSql($this->connection->createSchemaManager(), $this->platform, $from, $to) as $sql) {
            $this->addSql($sql);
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
