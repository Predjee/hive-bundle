<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.14 to 1.0 in one migration, as every release ships at most one: a property of the catalogue that visitors do not see,
 * sales, promotions, price agreements, the forms of a discount as rows instead of a list in a column, the versions of a form, and
 * who filled in a form for somebody else.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20280501120000 extends AbstractMigration
{
    private const string PROPERTIES = 'hive_catalog_attributes';

    private const string FORMS = 'hive_forms';

    private const string SUBMISSIONS = 'hive_submission';

    private const string VERSIONS = 'hive_form_versions';

    private const string SAVED = 'hive_saved_answers';

    private const string SALES = 'hive_shop_sales';

    private const string AGREEMENTS = 'hive_shop_price_agreements';

    private const string PROMOTIONS = 'hive_shop_promotions';

    /**
     * Discounts of either kind => the table with their forms, its column for them, and how Doctrine names the keys on both
     * columns.
     */
    private const array DISCOUNTS = [
        'hive_discount_codes' => ['hive_discount_code_forms', 'code_uuid', 'e351e42de7943a67', 'e351e42d455e54b1'],
        'hive_discount_code_series' => ['hive_discount_code_series_forms', 'series_uuid', 'f503e1ad3438d164', 'f503e1ad455e54b1'],
    ];

    /**
     * @var array<string, TableSpec>
     */
    private const array TABLES = [
        self::SALES => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'currency' => [
                    Types::STRING, [
                        'length' => 3,
                    ]],
                'percent' => [
                    Types::SMALLINT, [
                        'notnull' => false,
                    ]],
                'amount_cents' => [
                    Types::INTEGER, [
                        'notnull' => false,
                    ]],
                'starts_at' => [Types::DATETIME_IMMUTABLE, []],
                'ends_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'shown_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_shop_sales_product' => ['product_id', 'starts_at'],
            ],
        ],
    ];

    /**
     * @var array<string, TableSpec>
     */
    private const array AGREEMENT_TABLE = [
        self::AGREEMENTS => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'group_id' => [
                    Types::STRING, [
                        'length' => 190,
                        'notnull' => false,
                    ]],
                'scope' => [
                    Types::STRING, [
                        'length' => 20,
                    ]],
                'covered' => [Types::JSON, []],
                'steps' => [Types::JSON, []],
                'is_active' => [Types::BOOLEAN, []],
                'name' => [
                    Types::STRING, [
                        'length' => 190,
                    ]],
                'currency' => [
                    Types::STRING, [
                        'length' => 3,
                    ]],
            ],
            'primary' => ['id'],
        ],
    ];

    /**
     * @var array<string, TableSpec>
     */
    private const array PROMOTION_TABLE = [
        self::PROMOTIONS => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'names' => [Types::JSON, []],
                'every_units' => [Types::INTEGER, []],
                'percent' => [Types::SMALLINT, []],
                'starts_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'ends_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'is_active' => [Types::BOOLEAN, []],
                'shown_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'group_id' => [
                    Types::STRING, [
                        'length' => 190,
                        'notnull' => false,
                    ]],
                'scope' => [
                    Types::STRING, [
                        'length' => 20,
                    ]],
                'covered' => [Types::JSON, []],
            ],
            'primary' => ['id'],
        ],
    ];

    /**
     * @var array<string, TableSpec>
     */
    private const array VERSION_TABLE = [
        self::VERSIONS => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'form_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'number' => [Types::INTEGER, []],
                'definition' => [Types::JSON, []],
                'published_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'published_by' => [
                    Types::INTEGER, [
                        'notnull' => false,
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
                'fk_ae91a728455e54b1' => ['form_uuid', self::FORMS, 'uuid', 'CASCADE'],
            ],
        ],
    ];

    /**
     * @var array<string, TableSpec>
     */
    private const array SAVED_TABLE = [
        self::SAVED => [
            'columns' => [
                'hash' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'form_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'sealed' => [Types::TEXT, []],
                'expires_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['hash'],
            'indexes' => [
                'idx_dca66b2f455e54b1' => ['form_uuid'],
                'hive_saved_answers_expires' => ['expires_at'],
            ],
            'foreignKeys' => [
                'fk_dca66b2f455e54b1' => ['form_uuid', self::FORMS, 'uuid', 'CASCADE'],
            ],
        ],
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

    /**
     * Those that lean on no other table.
     *
     * @var array<string, TableSpec>
     */
    private const array OWN_TABLES = [
        'hive_shop_stock_alerts' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'item_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'email' => [
                    Types::STRING, [
                        'length' => 190,
                    ]],
                'locale' => [
                    Types::STRING, [
                        'length' => 16,
                    ]],
                'site' => [
                    Types::STRING, [
                        'length' => 255,
                    ]],
                'asked_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_shop_stock_alerts_once' => ['item_id', 'email'],
            ],
        ],
        'hive_catalog_hidden_channels' => [
            'columns' => [
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'channel' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
            ],
            'primary' => ['product_id', 'channel'],
            'indexes' => [
                'hive_catalog_hidden_channels_channel' => ['channel'],
            ],
        ],
        'hive_catalog_product_drafts' => [
            'columns' => [
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'locale' => [
                    Types::STRING, [
                        'length' => 15,
                    ]],
                'changes' => [Types::JSON, []],
                'saved_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['product_id', 'locale'],
        ],
        'hive_shop_gift_cards' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'code' => [
                    Types::STRING, [
                        'length' => 24,
                    ]],
                'amount_cents' => [Types::INTEGER, []],
                'currency' => [
                    Types::STRING, [
                        'length' => 3,
                    ]],
                'valid_until' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'blocked' => [
                    Types::BOOLEAN, [
                        'default' => false,
                    ]],
                'note' => [
                    Types::STRING, [
                        'length' => 255,
                        'notnull' => false,
                    ]],
                'mailed_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'made_at' => [Types::DATETIME_IMMUTABLE, []],
                'email' => [
                    Types::STRING, [
                        'length' => 190,
                        'notnull' => false,
                    ]],
                'sold_with' => [
                    Types::STRING, [
                        'length' => 36,
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_shop_gift_cards_order' => ['sold_with'],
            ],
            'unique' => [
                'hive_shop_gift_cards_code' => ['code'],
            ],
        ],
        'hive_shop_gift_card_uses' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'card_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'submission_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'move' => [
                    Types::STRING, [
                        'length' => 20,
                    ]],
                'amount_cents' => [Types::INTEGER, []],
                'moved_at' => [Types::DATETIME_IMMUTABLE, []],
                'refund_id' => [
                    Types::STRING, [
                        'length' => 36,
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_shop_gift_card_uses_order' => ['submission_uuid'],
                'idx_211efaae4acc9a20' => ['card_id'],
            ],
            'foreignKeys' => [
                'fk_211efaae4acc9a20' => ['card_id', 'hive_shop_gift_cards', 'id', 'CASCADE'],
            ],
        ],
        'hive_shop_reviews' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'submission_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'stars' => [Types::SMALLINT, []],
                'text' => [
                    Types::TEXT, [
                        'notnull' => false,
                    ]],
                'name' => [
                    Types::STRING, [
                        'length' => 100,
                        'notnull' => false,
                    ]],
                'email' => [
                    Types::STRING, [
                        'length' => 190,
                        'notnull' => false,
                    ]],
                'locale' => [
                    Types::STRING, [
                        'length' => 16,
                    ]],
                'written_at' => [Types::DATETIME_IMMUTABLE, []],
                'state' => [
                    Types::STRING, [
                        'length' => 20,
                    ]],
                'answer' => [
                    Types::TEXT, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_shop_reviews_product' => ['product_id', 'state'],
            ],
            'unique' => [
                'hive_shop_reviews_once' => ['submission_uuid', 'product_id'],
            ],
        ],
        'hive_shop_wishes' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'owner' => [
                    Types::STRING, [
                        'length' => 80,
                    ]],
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'item_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'added_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_shop_wishes_added' => ['added_at'],
            ],
            'unique' => [
                'hive_shop_wishes_once' => ['owner', 'product_id', 'item_id'],
            ],
        ],
        'hive_shop_parcels' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'submission_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'order_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'contents' => [Types::JSON, []],
                'sent_at' => [Types::DATETIME_IMMUTABLE, []],
                'tracking_url' => [
                    Types::STRING, [
                        'length' => 2000,
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_shop_parcels_submission' => ['submission_uuid', 'sent_at'],
                'idx_9491d4618d9f6d38' => ['order_id'],
            ],
            'foreignKeys' => [
                'fk_9491d4618d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
            ],
        ],
        'hive_shop_parcel_labels' => [
            'columns' => [
                'parcel_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'service' => [
                    Types::STRING, [
                        'length' => 50,
                    ]],
                'reference' => [
                    Types::STRING, [
                        'length' => 100,
                    ]],
                'tracking_number' => [
                    Types::STRING, [
                        'length' => 100,
                        'notnull' => false,
                    ]],
                'mime_type' => [
                    Types::STRING, [
                        'length' => 50,
                    ]],
                'content' => [Types::TEXT, []],
                'state' => [
                    Types::STRING, [
                        'length' => 20,
                    ]],
                'state_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['parcel_id'],
            'unique' => [
                'hive_shop_parcel_labels_reference' => ['service', 'reference'],
            ],
            'foreignKeys' => [
                'fk_fdf7c272465e670c' => ['parcel_id', 'hive_shop_parcels', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_set_parts' => [
            'columns' => [
                'set_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'part_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'units' => [Types::INTEGER, []],
                'position' => [Types::INTEGER, []],
            ],
            'primary' => ['set_id', 'part_id'],
            'indexes' => [
                'hive_catalog_set_parts_part' => ['part_id'],
                'idx_386fddc64584665a' => ['product_id'],
            ],
            'foreignKeys' => [
                'fk_386fddc64584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
            ],
        ],
        'hive_picking_rounds' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'picker_id' => [
                    Types::INTEGER, [
                        'notnull' => false,
                    ]],
                'started_at' => [Types::DATETIME_IMMUTABLE, []],
                'finished_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_picking_rounds_finished' => ['finished_at'],
            ],
        ],
        'hive_picking_orders' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'round_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'order_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'open_order_id' => [
                    Types::STRING, [
                        'length' => 36,
                        'notnull' => false,
                    ]],
                'box' => [Types::SMALLINT, []],
            ],
            'primary' => ['id'],
            'indexes' => [
                'idx_50594564a6005ca0' => ['round_id'],
                'idx_505945648d9f6d38' => ['order_id'],
            ],
            'unique' => [
                'hive_picking_orders_open' => ['open_order_id'],
            ],
            'foreignKeys' => [
                'fk_50594564a6005ca0' => ['round_id', 'hive_picking_rounds', 'id', 'CASCADE'],
                'fk_505945648d9f6d38' => ['order_id', 'hive_orders', 'id', 'CASCADE'],
            ],
        ],
        'hive_picking_goods' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'pick_order_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'position' => [Types::SMALLINT, []],
                'line_id' => [Types::INTEGER, []],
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
                'units' => [Types::INTEGER, []],
                'per_unit' => [Types::INTEGER, []],
                'picked' => [Types::INTEGER, []],
                'short' => [Types::BOOLEAN, []],
                'customer_text' => [
                    Types::TEXT, [
                        'notnull' => false,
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
        'hive_crm_contact_notes' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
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
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_crm_contact_notes_contact' => ['contact_id'],
                'hive_crm_contact_notes_due' => ['due_on', 'done_at'],
            ],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: properties visitors do not see, sales, promotions, price agreements, the forms of a discount, the versions of a form, and who filled one in.';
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
        if (! $schema->hasTable(self::SALES)) {
            $to = MigrationSchema::withTables($to, self::TABLES, $this->tableOptions($schema->getTable(self::PROPERTIES)));
        }
        if (! $schema->hasTable(self::AGREEMENTS)) {
            $to = MigrationSchema::withTables($to, self::AGREEMENT_TABLE, $this->tableOptions($schema->getTable(self::PROPERTIES)));
        }
        if (! $schema->hasTable(self::PROMOTIONS)) {
            $to = MigrationSchema::withTables($to, self::PROMOTION_TABLE, $this->tableOptions($schema->getTable(self::PROPERTIES)));
        }
        if (! $schema->hasTable(self::VERSIONS)) {
            $to = MigrationSchema::withTables($to, self::VERSION_TABLE, $this->tableOptions($schema->getTable(self::FORMS)));
        }
        foreach (self::OWN_TABLES as $table => $columns) {
            if (! $schema->hasTable($table)) {
                $to = MigrationSchema::withTables($to, [
                    $table => $columns,
                ], $this->tableOptions($schema->getTable(self::PROPERTIES)));
            }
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
        if (! $schema->hasTable(self::SAVED)) {
            $to = MigrationSchema::withTables($to, self::SAVED_TABLE, $this->tableOptions($schema->getTable(self::FORMS)));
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
