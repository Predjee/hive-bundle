<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.11 to 0.12 in one migration, as every release ships at most one: what other systems know about an order, and which fields
 * they keep.
 *
 * Each step checks the schema it changes, so a database part-way through runs the rest.
 *
 * @phpstan-import-type ColumnSpec from MigrationSchema
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20271201120000 extends AbstractMigration
{
    private const string ORDERS = 'hive_orders';

    private const string LINES = 'hive_order_lines';

    private const string PRODUCTS = 'hive_catalog_products';

    private const string FEEDS = 'hive_catalog_item_feeds';

    private const string HANDOVERS = 'hive_order_handovers';

    /**
     * @var array<string, ColumnSpec>
     */
    private const array LINE_COLUMNS = [
        'article_number' => [
            Types::STRING, [
                'length' => 255,
                'notnull' => false,
            ]],
    ];

    /**
     * @var array<string, TableSpec>
     */
    private const array TABLES = [
        self::FEEDS => [
            'columns' => [
                'item_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'field' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'source' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
            ],
            'primary' => ['item_id', 'field'],
            'indexes' => [
                'IDX_FC984C8A4584665A' => ['product_id'],
                'hive_catalog_item_feeds_source' => ['source', 'field'],
            ],
            'foreignKeys' => [
                'FK_FC984C8A4584665A' => ['product_id', self::PRODUCTS, 'id', 'CASCADE'],
            ],
        ],
        self::HANDOVERS => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'order_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'system_name' => [
                    Types::STRING, [
                        'length' => 64,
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
                'next_try_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_order_handovers_next_try' => ['next_try_at'],
                'hive_order_handovers_reference' => ['system_name', 'reference'],
            ],
            'unique' => [
                'hive_order_handovers_system' => ['order_id', 'system_name'],
            ],
            'foreignKeys' => [
                'FK_FF4D3EEB8D9F6D38' => ['order_id', self::ORDERS, 'id', 'CASCADE'],
            ],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.12: orders, stock and prices in other systems.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (MigrationSchema::startsAtOne($schema, 'fw_forms')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $this->abortIf(! $schema->hasTable(self::ORDERS), self::ORDERS . ' does not exist: earlier migrations have not run.');

        $to = $schema->hasTable(self::HANDOVERS) ? $schema : MigrationSchema::withTables($schema, self::TABLES, $this->tableOptions($schema->getTable(self::ORDERS)));
        if (! $schema->getTable(self::LINES)->hasColumn('article_number')) {
            $to = MigrationSchema::withColumns($to, self::LINES, self::LINE_COLUMNS);
        }
        $this->migrateTo($schema, $to);
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.12 cannot be folded back into 0.11; restore a database backup instead.');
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
