<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.8 to 0.9 in one migration, as every release ships at most one. In order:
 *
 * - The mails of the last day get their count in `hive_mail_volume`, so a hosting limit is seen coming.
 * - The catalogue gets its tabs, properties, choices and product types, with the tab *General* and the property `name`
 *   that every product type starts with, and its products, variants, article numbers, values, completeness
 *   and its category tree.
 *
 * Each step checks the schema it changes, so a database part-way through runs the rest.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20270501120000 extends AbstractMigration
{
    private const string FORMS = 'hive_forms';

    private const string MAIL_VOLUME = 'hive_mail_volume';

    /**
     * @var TableSpec
     */
    private const array MAIL_VOLUME_TABLE = [
        'columns' => [
            'id' => [
                Types::INTEGER, [
                    'autoincrement' => true,
                ]],
            'sent_at' => [Types::DATETIME_IMMUTABLE, []],
            'recipients' => [Types::INTEGER, []],
        ],
        'primary' => ['id'],
        'indexes' => [
            'hive_mail_volume_sent_at' => ['sent_at'],
        ],
    ];

    private const string ATTRIBUTES = 'hive_catalog_attributes';

    private const string GENERAL_GROUP_ID = '01990000-0000-7000-8000-000000000001';

    private const string NAME_ATTRIBUTE_ID = '01990000-0000-7000-8000-000000000002';

    private const array UUID = [
        Types::STRING, [
            'length' => 36,
        ]];

    private const array CODE = [
        Types::STRING, [
            'length' => 60,
        ]];

    private const array LOCALE = [
        Types::STRING, [
            'length' => 15,
        ]];

    /**
     * How search engines see a product or category in one language.
     */
    private const array SEARCH_APPEARANCE = [
        'seo_title' => [
            Types::STRING, [
                'length' => 255,
                'notnull' => false,
            ]],
        'seo_description' => [
            Types::TEXT, [
                'notnull' => false,
            ]],
        'no_index' => [Types::BOOLEAN, []],
        'hide_in_sitemap' => [Types::BOOLEAN, []],
    ];

    private const array LABEL = [
        Types::STRING, [
            'length' => 255,
        ]];

    private const array OPTIONAL_UUID = [
        Types::STRING, [
            'length' => 36,
            'notnull' => false,
        ]];

    private const array SKU = [
        Types::STRING, [
            'length' => 64,
            'notnull' => false,
        ]];

    private const array EXTERNAL_ID = [
        Types::STRING, [
            'length' => 255,
            'notnull' => false,
        ]];

    /**
     * Each catalogue table in the order they are created, so every foreign key finds its table.
     *
     * @var array<non-empty-string, TableSpec>
     */
    private const array CATALOG_TABLES = [
        'hive_catalog_attribute_groups' => [
            'columns' => [
                'id' => self::UUID,
                'code' => self::CODE,
                'position' => [Types::INTEGER, []],
                'external_id' => self::EXTERNAL_ID,
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_attribute_group_code' => ['code'],
                'hive_catalog_attribute_group_external' => ['external_id'],
            ],
        ],
        'hive_catalog_attribute_group_translations' => [
            'columns' => [
                'group_id' => self::UUID,
                'locale' => self::LOCALE,
                'label' => self::LABEL,
            ],
            'primary' => ['group_id', 'locale'],
            'indexes' => [
                'IDX_8F35D837FE54D947' => ['group_id'],
            ],
            'foreignKeys' => [
                'FK_8F35D837FE54D947' => ['group_id', 'hive_catalog_attribute_groups', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_attributes' => [
            'columns' => [
                'id' => self::UUID,
                'code' => self::CODE,
                'type' => [
                    Types::STRING, [
                        'length' => 40,
                    ]],
                'group_id' => self::UUID,
                'position' => [Types::INTEGER, []],
                'translatable' => [Types::BOOLEAN, []],
                'unique_values' => [Types::BOOLEAN, []],
                'filterable' => [Types::BOOLEAN, []],
                'search_slot' => [
                    Types::SMALLINT, [
                        'notnull' => false,
                    ]],
                'filter_display' => [
                    Types::STRING, [
                        'length' => 10,
                    ]],
                'settings' => [Types::JSON, []],
                'external_id' => self::EXTERNAL_ID,
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_attribute_code' => ['code'],
                'hive_catalog_attribute_external' => ['external_id'],
            ],
            'indexes' => [
                'IDX_BD8D3C05FE54D947' => ['group_id'],
            ],
            'foreignKeys' => [
                'FK_BD8D3C05FE54D947' => ['group_id', 'hive_catalog_attribute_groups', 'id', 'RESTRICT'],
            ],
        ],
        'hive_catalog_attribute_translations' => [
            'columns' => [
                'attribute_id' => self::UUID,
                'locale' => self::LOCALE,
                'label' => self::LABEL,
                'help' => [
                    Types::TEXT, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['attribute_id', 'locale'],
            'indexes' => [
                'IDX_FF702339B6E62EFA' => ['attribute_id'],
            ],
            'foreignKeys' => [
                'FK_FF702339B6E62EFA' => ['attribute_id', 'hive_catalog_attributes', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_attribute_options' => [
            'columns' => [
                'id' => self::UUID,
                'attribute_id' => self::UUID,
                'code' => self::CODE,
                'position' => [Types::INTEGER, []],
                'external_id' => self::EXTERNAL_ID,
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_attribute_option_code' => ['attribute_id', 'code'],
                'hive_catalog_attribute_option_external' => ['external_id'],
            ],
            'indexes' => [
                'IDX_F902878BB6E62EFA' => ['attribute_id'],
            ],
            'foreignKeys' => [
                'FK_F902878BB6E62EFA' => ['attribute_id', 'hive_catalog_attributes', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_attribute_option_translations' => [
            'columns' => [
                'option_id' => self::UUID,
                'locale' => self::LOCALE,
                'label' => self::LABEL,
            ],
            'primary' => ['option_id', 'locale'],
            'indexes' => [
                'IDX_9E5C6687A7C41D6F' => ['option_id'],
            ],
            'foreignKeys' => [
                'FK_9E5C6687A7C41D6F' => ['option_id', 'hive_catalog_attribute_options', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_product_types' => [
            'columns' => [
                'id' => self::UUID,
                'code' => self::CODE,
                'external_id' => self::EXTERNAL_ID,
                'low_stock_at' => [
                    Types::INTEGER, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_product_type_code' => ['code'],
                'hive_catalog_product_type_external' => ['external_id'],
            ],
        ],
        'hive_catalog_product_type_translations' => [
            'columns' => [
                'product_type_id' => self::UUID,
                'locale' => self::LOCALE,
                'label' => self::LABEL,
            ],
            'primary' => ['product_type_id', 'locale'],
            'indexes' => [
                'IDX_1EFC3E0714959723' => ['product_type_id'],
            ],
            'foreignKeys' => [
                'FK_1EFC3E0714959723' => ['product_type_id', 'hive_catalog_product_types', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_product_type_attributes' => [
            'columns' => [
                'product_type_id' => self::UUID,
                'attribute_id' => self::UUID,
                'position' => [Types::INTEGER, []],
                'required' => [Types::BOOLEAN, []],
                'mode' => [
                    Types::STRING, [
                        'length' => 20,
                    ]],
                'axis_position' => [
                    Types::SMALLINT, [
                        'notnull' => false,
                    ]],
                'role' => [
                    Types::STRING, [
                        'length' => 20,
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['product_type_id', 'attribute_id'],
            'indexes' => [
                'IDX_977F4FDF14959723' => ['product_type_id'],
                'IDX_977F4FDFB6E62EFA' => ['attribute_id'],
            ],
            'foreignKeys' => [
                'FK_977F4FDF14959723' => ['product_type_id', 'hive_catalog_product_types', 'id', 'CASCADE'],
                'FK_977F4FDFB6E62EFA' => ['attribute_id', 'hive_catalog_attributes', 'id', 'RESTRICT'],
            ],
        ],
        'hive_catalog_products' => [
            'columns' => [
                'id' => self::UUID,
                'product_type_id' => self::UUID,
                'sku' => self::SKU,
                'enabled' => [Types::BOOLEAN, []],
                'external_id' => self::EXTERNAL_ID,
                'created_at' => [Types::DATETIME_IMMUTABLE, []],
                'changed_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_product_external' => ['external_id'],
            ],
            'indexes' => [
                'hive_catalog_product_type_enabled' => ['product_type_id', 'enabled'],
                'IDX_D707BAE214959723' => ['product_type_id'],
            ],
            'foreignKeys' => [
                'FK_D707BAE214959723' => ['product_type_id', 'hive_catalog_product_types', 'id', 'RESTRICT'],
            ],
        ],
        'hive_catalog_variants' => [
            'columns' => [
                'id' => self::UUID,
                'product_id' => self::UUID,
                'sku' => self::SKU,
                'enabled' => [Types::BOOLEAN, []],
                'position' => [Types::INTEGER, []],
                'axis_key' => self::LABEL,
                'external_id' => self::EXTERNAL_ID,
                'created_at' => [Types::DATETIME_IMMUTABLE, []],
                'changed_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_variant_axes' => ['product_id', 'axis_key'],
                'hive_catalog_variant_external' => ['external_id'],
            ],
            'indexes' => [
                'IDX_D725B3594584665A' => ['product_id'],
            ],
            'foreignKeys' => [
                'FK_D725B3594584665A' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_stock' => [
            'columns' => [
                'item_id' => self::UUID,
                'product_id' => self::UUID,
                'variant_id' => self::OPTIONAL_UUID,
                'on_hand' => [Types::INTEGER, []],
            ],
            'primary' => ['item_id'],
            'indexes' => [
                'IDX_F45255674584665A' => ['product_id'],
                'IDX_F45255673B69A9AF' => ['variant_id'],
            ],
            'foreignKeys' => [
                'FK_F45255674584665A' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                'FK_F45255673B69A9AF' => ['variant_id', 'hive_catalog_variants', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_skus' => [
            'columns' => [
                'sku' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'product_id' => self::UUID,
                'owner_id' => self::UUID,
            ],
            'primary' => ['sku'],
            'indexes' => [
                'IDX_336A48A94584665A' => ['product_id'],
            ],
            'foreignKeys' => [
                'FK_336A48A94584665A' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_values' => [
            'columns' => [
                'id' => [
                    Types::BIGINT, [
                        'autoincrement' => true,
                    ]],
                'product_id' => self::UUID,
                'variant_id' => self::OPTIONAL_UUID,
                'owner_id' => self::UUID,
                'attribute_id' => self::UUID,
                'locale' => self::LOCALE,
                'part' => [
                    Types::STRING, [
                        'length' => 30,
                    ]],
                'position' => [Types::SMALLINT, []],
                'string_value' => [
                    Types::STRING, [
                        'length' => 255,
                        'notnull' => false,
                    ]],
                'text_value' => [
                    Types::TEXT, [
                        'notnull' => false,
                    ]],
                'integer_value' => [
                    Types::BIGINT, [
                        'notnull' => false,
                    ]],
                'boolean_value' => [
                    Types::BOOLEAN, [
                        'notnull' => false,
                    ]],
                'date_value' => [
                    Types::DATE_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'datetime_value' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
                'option_id' => self::OPTIONAL_UUID,
                'reference_kind' => [
                    Types::STRING, [
                        'length' => 30,
                        'notnull' => false,
                    ]],
                'reference_id' => self::OPTIONAL_UUID,
                'json_value' => [
                    Types::JSON, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_value_key' => ['owner_id', 'attribute_id', 'locale', 'part', 'position'],
            ],
            'indexes' => [
                'hive_catalog_value_string' => ['attribute_id', 'string_value'],
                'hive_catalog_value_integer' => ['attribute_id', 'integer_value'],
                'hive_catalog_value_date' => ['attribute_id', 'date_value'],
                'hive_catalog_value_option' => ['attribute_id', 'option_id'],
                'hive_catalog_value_reference' => ['reference_kind', 'reference_id'],
                'IDX_A47CBD46A7C41D6F' => ['option_id'],
                'IDX_A47CBD464584665A' => ['product_id'],
                'IDX_A47CBD463B69A9AF' => ['variant_id'],
                'IDX_A47CBD46B6E62EFA' => ['attribute_id'],
            ],
            'foreignKeys' => [
                'FK_A47CBD46A7C41D6F' => ['option_id', 'hive_catalog_attribute_options', 'id', 'RESTRICT'],
                'FK_A47CBD464584665A' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                'FK_A47CBD463B69A9AF' => ['variant_id', 'hive_catalog_variants', 'id', 'CASCADE'],
                'FK_A47CBD46B6E62EFA' => ['attribute_id', 'hive_catalog_attributes', 'id', 'RESTRICT'],
            ],
        ],
        'hive_catalog_completeness' => [
            'columns' => [
                'owner_id' => self::UUID,
                'locale' => self::LOCALE,
                'product_id' => self::UUID,
                'variant_id' => self::OPTIONAL_UUID,
                'filled' => [Types::SMALLINT, []],
                'required' => [Types::SMALLINT, []],
                'complete' => [Types::BOOLEAN, []],
                'missing' => [Types::JSON, []],
            ],
            'primary' => ['owner_id', 'locale'],
            'indexes' => [
                'hive_catalog_completeness_locale' => ['locale', 'complete'],
                'IDX_9E4F77094584665A' => ['product_id'],
                'IDX_9E4F77093B69A9AF' => ['variant_id'],
            ],
            'foreignKeys' => [
                'FK_9E4F77094584665A' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                'FK_9E4F77093B69A9AF' => ['variant_id', 'hive_catalog_variants', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_categories' => [
            'columns' => [
                'id' => self::UUID,
                'parent_id' => self::OPTIONAL_UUID,
                'path' => self::LABEL,
                'depth' => [Types::SMALLINT, []],
                'position' => [Types::INTEGER, []],
                'external_id' => self::EXTERNAL_ID,
                'filters' => [
                    Types::JSON, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'unique' => [
                'hive_catalog_category_external' => ['external_id'],
            ],
            'indexes' => [
                'hive_catalog_category_path' => ['path'],
                'IDX_B6E5E41D727ACA70' => ['parent_id'],
            ],
            'foreignKeys' => [
                'FK_B6E5E41D727ACA70' => ['parent_id', 'hive_catalog_categories', 'id', 'RESTRICT'],
            ],
        ],
        'hive_catalog_category_translations' => [
            'columns' => [
                'category_id' => self::UUID,
                'locale' => self::LOCALE,
                'name' => self::LABEL,
                'slug' => self::LABEL,
                ...self::SEARCH_APPEARANCE,
            ],
            'primary' => ['category_id', 'locale'],
            'indexes' => [
                'hive_catalog_category_slug' => ['locale', 'slug'],
                'IDX_E5F6762612469DE2' => ['category_id'],
            ],
            'foreignKeys' => [
                'FK_E5F6762612469DE2' => ['category_id', 'hive_catalog_categories', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_product_seo' => [
            'columns' => [
                'product_id' => self::UUID,
                'locale' => self::LOCALE,
                ...self::SEARCH_APPEARANCE,
                'slug' => [
                    Types::STRING, [
                        'length' => 255,
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['product_id', 'locale'],
            'indexes' => [
                'IDX_ACBD2B3E4584665A' => ['product_id'],
            ],
            'foreignKeys' => [
                'FK_ACBD2B3E4584665A' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_product_categories' => [
            'columns' => [
                'product_id' => self::UUID,
                'category_id' => self::UUID,
                'position' => [Types::INTEGER, []],
            ],
            'primary' => ['product_id', 'category_id'],
            'indexes' => [
                'hive_catalog_product_category_order' => ['category_id', 'position'],
                'IDX_3C89F8E54584665A' => ['product_id'],
                'IDX_3C89F8E512469DE2' => ['category_id'],
            ],
            'foreignKeys' => [
                'FK_3C89F8E54584665A' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                'FK_3C89F8E512469DE2' => ['category_id', 'hive_catalog_categories', 'id', 'CASCADE'],
            ],
        ],
        'hive_catalog_jobs' => [
            'columns' => [
                'id' => self::UUID,
                'kind' => [
                    Types::STRING, [
                        'length' => 30,
                    ]],
                'locale' => self::LOCALE,
                'input' => [Types::JSON, []],
                'total' => [Types::INTEGER, []],
                'trial' => [Types::BOOLEAN, []],
                'position' => [Types::INTEGER, []],
                'changed' => [Types::INTEGER, []],
                'refused' => [Types::INTEGER, []],
                'status' => [
                    Types::STRING, [
                        'length' => 10,
                    ]],
                'created_at' => [Types::DATETIME_IMMUTABLE, []],
                'finished_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
        ],
        'hive_catalog_job_items' => [
            'columns' => [
                'job_id' => self::UUID,
                'position' => [Types::INTEGER, []],
                'subject' => [
                    Types::STRING, [
                        'length' => 255,
                    ]],
                'data' => [
                    Types::JSON, [
                        'notnull' => false,
                    ]],
                'refusal' => [
                    Types::STRING, [
                        'length' => 120,
                        'notnull' => false,
                    ]],
                'refusal_parameters' => [Types::JSON, []],
            ],
            'primary' => ['job_id', 'position'],
            'indexes' => [
                'IDX_259CD263BE04EA9' => ['job_id'],
            ],
            'foreignKeys' => [
                'FK_259CD263BE04EA9' => ['job_id', 'hive_catalog_jobs', 'id', 'CASCADE'],
            ],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.9: a count of the mails of the last day; the tabs, properties, choices, product types, products, variants, values, completeness and categories of the catalogue.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (MigrationSchema::startsAtOne($schema, 'fw_forms')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $this->abortIf(! $schema->hasTable(self::FORMS), self::FORMS . ' does not exist: earlier migrations have not run.');

        $to = $schema;
        if (! $schema->hasTable(self::MAIL_VOLUME)) {
            $to = $this->migrateTo($to, MigrationSchema::withTables($to, [
                self::MAIL_VOLUME => self::MAIL_VOLUME_TABLE,
            ], $this->tableOptions($schema->getTable(self::FORMS))));
        }
        if (! $schema->hasTable(self::ATTRIBUTES)) {
            $this->migrateTo($to, MigrationSchema::withTables($to, self::CATALOG_TABLES, $this->tableOptions($schema->getTable(self::FORMS))));
            $this->addCatalogBasics();
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.9 cannot be folded back into 0.8; restore a database backup instead.');
    }

    /**
     * The tab *General* and the property `name` every product type starts with.
     */
    private function addCatalogBasics(): void
    {
        $this->addSql('INSERT INTO hive_catalog_attribute_groups (id, code, position, external_id) VALUES (?, ?, 0, NULL)', [self::GENERAL_GROUP_ID, 'general']);
        $this->addSql(
            "INSERT INTO hive_catalog_attributes (id, code, type, group_id, position, translatable, unique_values, filterable, search_slot, filter_display, settings, external_id) VALUES (?, 'name', 'text', ?, 0, 1, 0, 0, NULL, 'boxes', '[]', NULL)",
            [self::NAME_ATTRIBUTE_ID, self::GENERAL_GROUP_ID],
        );
        foreach ([
            'en' => ['General', 'Name'],
            'nl' => ['Algemeen', 'Naam'],
        ] as $locale => [$group, $name]) {
            $this->addSql('INSERT INTO hive_catalog_attribute_group_translations (group_id, locale, label) VALUES (?, ?, ?)', [self::GENERAL_GROUP_ID, $locale, $group]);
            $this->addSql('INSERT INTO hive_catalog_attribute_translations (attribute_id, locale, label, help) VALUES (?, ?, ?, NULL)', [self::NAME_ATTRIBUTE_ID, $locale, $name]);
        }
    }

    private function migrateTo(Schema $from, Schema $to): Schema
    {
        foreach (MigrationSchema::diffSql($this->connection->createSchemaManager(), $this->platform, $from, $to) as $sql) {
            $this->addSql($sql);
        }

        return $to;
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
