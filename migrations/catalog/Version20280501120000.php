<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S40Catalog;

use Doctrine\DBAL\Types\Types;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\TablesOfASlice;

final class Version20280501120000 extends TablesOfASlice
{
    private const string GENERAL_GROUP_ID = '01990000-0000-7000-8000-000000000001';

    private const string NAME_ATTRIBUTE_ID = '01990000-0000-7000-8000-000000000002';

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: the tables of products and their properties.';
    }

    #[\Override]
    protected function tables(): array
    {
        return [
            'hive_catalog_attribute_group_translations' => [
                'columns' => [
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'label' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'group_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['group_id', 'locale'],
                'indexes' => [
                    'idx_8f35d837fe54d947' => ['group_id'],
                ],
                'foreignKeys' => [
                    'fk_8f35d837fe54d947' => ['group_id', 'hive_catalog_attribute_groups', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_attribute_groups' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 60,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'external_id' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_catalog_attribute_group_code' => ['code'],
                    'hive_catalog_attribute_group_external' => ['external_id'],
                ],
            ],
            'hive_catalog_attribute_option_translations' => [
                'columns' => [
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'label' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'option_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['option_id', 'locale'],
                'indexes' => [
                    'idx_9e5c6687a7c41d6f' => ['option_id'],
                ],
                'foreignKeys' => [
                    'fk_9e5c6687a7c41d6f' => ['option_id', 'hive_catalog_attribute_options', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_attribute_options' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'external_id' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 60,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'attribute_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_catalog_attribute_option_code' => ['attribute_id', 'code'],
                    'hive_catalog_attribute_option_external' => ['external_id'],
                ],
                'indexes' => [
                    'idx_f902878bb6e62efa' => ['attribute_id'],
                ],
                'foreignKeys' => [
                    'fk_f902878bb6e62efa' => ['attribute_id', 'hive_catalog_attributes', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_attribute_translations' => [
                'columns' => [
                    'help' => [
                        Types::TEXT, [
                            'notnull' => false,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'label' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'attribute_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['attribute_id', 'locale'],
                'indexes' => [
                    'idx_ff702339b6e62efa' => ['attribute_id'],
                ],
                'foreignKeys' => [
                    'fk_ff702339b6e62efa' => ['attribute_id', 'hive_catalog_attributes', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_attributes' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'unique_values' => [Types::BOOLEAN, []],
                    'settings' => [Types::JSON, []],
                    'external_id' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 60,
                        ]],
                    'type' => [
                        Types::STRING, [
                            'length' => 40,
                        ]],
                    'translatable' => [Types::BOOLEAN, []],
                    'filterable' => [Types::BOOLEAN, []],
                    'search_slot' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'filter_display' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'shown' => [
                        Types::BOOLEAN, [
                            'default' => true,
                        ]],
                    'group_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_catalog_attribute_code' => ['code'],
                    'hive_catalog_attribute_external' => ['external_id'],
                ],
                'indexes' => [
                    'idx_bd8d3c05fe54d947' => ['group_id'],
                ],
                'foreignKeys' => [
                    'fk_bd8d3c05fe54d947' => ['group_id', 'hive_catalog_attribute_groups', 'id', 'RESTRICT'],
                ],
            ],
            'hive_catalog_categories' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'path' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'depth' => [Types::SMALLINT, []],
                    'position' => [Types::INTEGER, []],
                    'external_id' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'filters' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'parent_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_catalog_category_external' => ['external_id'],
                ],
                'indexes' => [
                    'hive_catalog_category_path' => ['path'],
                    'idx_b6e5e41d727aca70' => ['parent_id'],
                ],
                'foreignKeys' => [
                    'fk_b6e5e41d727aca70' => ['parent_id', 'hive_catalog_categories', 'id', 'RESTRICT'],
                ],
            ],
            'hive_catalog_category_translations' => [
                'columns' => [
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'name' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'slug' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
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
                    'category_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['category_id', 'locale'],
                'indexes' => [
                    'hive_catalog_category_slug' => ['locale', 'slug'],
                    'idx_e5f6762612469de2' => ['category_id'],
                ],
                'foreignKeys' => [
                    'fk_e5f6762612469de2' => ['category_id', 'hive_catalog_categories', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_completeness' => [
                'columns' => [
                    'filled' => [Types::SMALLINT, []],
                    'required' => [Types::SMALLINT, []],
                    'complete' => [Types::BOOLEAN, []],
                    'missing' => [Types::JSON, []],
                    'owner_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'variant_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['owner_id', 'locale'],
                'indexes' => [
                    'hive_catalog_completeness_locale' => ['locale', 'complete'],
                    'idx_9e4f77094584665a' => ['product_id'],
                    'idx_9e4f77093b69a9af' => ['variant_id'],
                ],
                'foreignKeys' => [
                    'fk_9e4f77094584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                    'fk_9e4f77093b69a9af' => ['variant_id', 'hive_catalog_variants', 'id', 'CASCADE'],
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
            'hive_catalog_item_feeds' => [
                'columns' => [
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'field' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'source' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['item_id', 'field'],
                'indexes' => [
                    'hive_catalog_item_feeds_source' => ['source', 'field'],
                    'idx_fc984c8a4584665a' => ['product_id'],
                ],
                'foreignKeys' => [
                    'fk_fc984c8a4584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_job_items' => [
                'columns' => [
                    'refusal' => [
                        Types::STRING, [
                            'length' => 120,
                            'notnull' => false,
                        ]],
                    'refusal_parameters' => [Types::JSON, []],
                    'position' => [Types::INTEGER, []],
                    'subject' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'data' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'job_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['job_id', 'position'],
                'indexes' => [
                    'idx_259cd263be04ea9' => ['job_id'],
                ],
                'foreignKeys' => [
                    'fk_259cd263be04ea9' => ['job_id', 'hive_catalog_jobs', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_jobs' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'changed' => [Types::INTEGER, []],
                    'refused' => [Types::INTEGER, []],
                    'status' => [
                        Types::STRING, [
                            'length' => 10,
                        ]],
                    'finished_at' => [
                        Types::DATETIME_IMMUTABLE, [
                            'notnull' => false,
                        ]],
                    'kind' => [
                        Types::STRING, [
                            'length' => 30,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'input' => [Types::JSON, []],
                    'total' => [Types::INTEGER, []],
                    'trial' => [Types::BOOLEAN, []],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                ],
                'primary' => ['id'],
            ],
            'hive_catalog_product_categories' => [
                'columns' => [
                    'position' => [Types::INTEGER, []],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'category_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['product_id', 'category_id'],
                'indexes' => [
                    'hive_catalog_product_category_order' => ['category_id', 'position'],
                    'idx_3c89f8e54584665a' => ['product_id'],
                    'idx_3c89f8e512469de2' => ['category_id'],
                ],
                'foreignKeys' => [
                    'fk_3c89f8e54584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                    'fk_3c89f8e512469de2' => ['category_id', 'hive_catalog_categories', 'id', 'CASCADE'],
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
            'hive_catalog_product_seo' => [
                'columns' => [
                    'slug' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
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
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['product_id', 'locale'],
                'indexes' => [
                    'idx_acbd2b3e4584665a' => ['product_id'],
                ],
                'foreignKeys' => [
                    'fk_acbd2b3e4584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_product_syncs' => [
                'columns' => [
                    'checksum' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'seen_at' => [Types::DATETIME_IMMUTABLE, []],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['product_id'],
                'foreignKeys' => [
                    'fk_3071c68d4584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_product_type_attributes' => [
                'columns' => [
                    'axis_position' => [
                        Types::SMALLINT, [
                            'notnull' => false,
                        ]],
                    'role' => [
                        Types::STRING, [
                            'length' => 20,
                            'notnull' => false,
                        ]],
                    'position' => [Types::INTEGER, []],
                    'required' => [Types::BOOLEAN, []],
                    'mode' => [
                        Types::STRING, [
                            'length' => 20,
                        ]],
                    'product_type_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'attribute_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['product_type_id', 'attribute_id'],
                'indexes' => [
                    'idx_977f4fdf14959723' => ['product_type_id'],
                    'idx_977f4fdfb6e62efa' => ['attribute_id'],
                ],
                'foreignKeys' => [
                    'fk_977f4fdf14959723' => ['product_type_id', 'hive_catalog_product_types', 'id', 'CASCADE'],
                    'fk_977f4fdfb6e62efa' => ['attribute_id', 'hive_catalog_attributes', 'id', 'RESTRICT'],
                ],
            ],
            'hive_catalog_product_type_translations' => [
                'columns' => [
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'label' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'product_type_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['product_type_id', 'locale'],
                'indexes' => [
                    'idx_1efc3e0714959723' => ['product_type_id'],
                ],
                'foreignKeys' => [
                    'fk_1efc3e0714959723' => ['product_type_id', 'hive_catalog_product_types', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_product_types' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'external_id' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'low_stock_at' => [
                        Types::INTEGER, [
                            'notnull' => false,
                        ]],
                    'code' => [
                        Types::STRING, [
                            'length' => 60,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_catalog_product_type_code' => ['code'],
                    'hive_catalog_product_type_external' => ['external_id'],
                ],
            ],
            'hive_catalog_products' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'sku' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'enabled' => [Types::BOOLEAN, []],
                    'external_id' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'changed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'source' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'source_fields' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'source_gone' => [
                        Types::BOOLEAN, [
                            'default' => false,
                        ]],
                    'product_type_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_catalog_product_external' => ['external_id'],
                ],
                'indexes' => [
                    'hive_catalog_product_type_enabled' => ['product_type_id', 'enabled'],
                    'hive_catalog_product_source' => ['source'],
                    'idx_d707bae214959723' => ['product_type_id'],
                ],
                'foreignKeys' => [
                    'fk_d707bae214959723' => ['product_type_id', 'hive_catalog_product_types', 'id', 'RESTRICT'],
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
                    'units' => [Types::INTEGER, []],
                    'position' => [Types::INTEGER, []],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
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
            'hive_catalog_skus' => [
                'columns' => [
                    'sku' => [
                        Types::STRING, [
                            'length' => 64,
                        ]],
                    'owner_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['sku'],
                'indexes' => [
                    'idx_336a48a94584665a' => ['product_id'],
                ],
                'foreignKeys' => [
                    'fk_336a48a94584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_stock' => [
                'columns' => [
                    'item_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'on_hand' => [Types::INTEGER, []],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'variant_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                ],
                'primary' => ['item_id'],
                'indexes' => [
                    'idx_f45255674584665a' => ['product_id'],
                    'idx_f45255673b69a9af' => ['variant_id'],
                ],
                'foreignKeys' => [
                    'fk_f45255674584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                    'fk_f45255673b69a9af' => ['variant_id', 'hive_catalog_variants', 'id', 'CASCADE'],
                ],
            ],
            'hive_catalog_values' => [
                'columns' => [
                    'id' => [
                        Types::BIGINT, [
                            'autoincrement' => true,
                        ]],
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
                    'reference_kind' => [
                        Types::STRING, [
                            'length' => 30,
                            'notnull' => false,
                        ]],
                    'reference_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'json_value' => [
                        Types::JSON, [
                            'notnull' => false,
                        ]],
                    'owner_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'locale' => [
                        Types::STRING, [
                            'length' => 15,
                        ]],
                    'part' => [
                        Types::STRING, [
                            'length' => 30,
                        ]],
                    'position' => [Types::SMALLINT, []],
                    'option_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'variant_id' => [
                        Types::STRING, [
                            'length' => 36,
                            'notnull' => false,
                        ]],
                    'attribute_id' => [
                        Types::STRING, [
                            'length' => 36,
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
                    'idx_a47cbd46a7c41d6f' => ['option_id'],
                    'idx_a47cbd464584665a' => ['product_id'],
                    'idx_a47cbd463b69a9af' => ['variant_id'],
                    'idx_a47cbd46b6e62efa' => ['attribute_id'],
                ],
                'foreignKeys' => [
                    'fk_a47cbd46a7c41d6f' => ['option_id', 'hive_catalog_attribute_options', 'id', 'RESTRICT'],
                    'fk_a47cbd464584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                    'fk_a47cbd463b69a9af' => ['variant_id', 'hive_catalog_variants', 'id', 'CASCADE'],
                    'fk_a47cbd46b6e62efa' => ['attribute_id', 'hive_catalog_attributes', 'id', 'RESTRICT'],
                ],
            ],
            'hive_catalog_variants' => [
                'columns' => [
                    'id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                    'sku' => [
                        Types::STRING, [
                            'length' => 64,
                            'notnull' => false,
                        ]],
                    'enabled' => [Types::BOOLEAN, []],
                    'position' => [Types::INTEGER, []],
                    'external_id' => [
                        Types::STRING, [
                            'length' => 255,
                            'notnull' => false,
                        ]],
                    'created_at' => [Types::DATETIME_IMMUTABLE, []],
                    'changed_at' => [Types::DATETIME_IMMUTABLE, []],
                    'axis_key' => [
                        Types::STRING, [
                            'length' => 255,
                        ]],
                    'product_id' => [
                        Types::STRING, [
                            'length' => 36,
                        ]],
                ],
                'primary' => ['id'],
                'unique' => [
                    'hive_catalog_variant_axes' => ['product_id', 'axis_key'],
                    'hive_catalog_variant_external' => ['external_id'],
                ],
                'indexes' => [
                    'idx_d725b3594584665a' => ['product_id'],
                ],
                'foreignKeys' => [
                    'fk_d725b3594584665a' => ['product_id', 'hive_catalog_products', 'id', 'CASCADE'],
                ],
            ],
        ];
    }

    /**
     * The first tab and the name, which every product has.
     */
    #[\Override]
    protected function fill(): void
    {
        $this->addSql('INSERT INTO hive_catalog_attribute_groups (id, code, position, external_id) VALUES (?, ?, 0, NULL)', [self::GENERAL_GROUP_ID, 'general']);
        $this->addSql(
            "INSERT INTO hive_catalog_attributes (id, code, type, group_id, position, translatable, unique_values, filterable, shown, search_slot, filter_display, settings, external_id) VALUES (?, 'name', 'text', ?, 0, 1, 0, 0, 1, NULL, 'boxes', '[]', NULL)",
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
}
