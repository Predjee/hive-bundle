<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.10 to 0.11 in one migration, as every release ships at most one: which system a product comes from.
 *
 * Each step checks the schema it changes, so a database part-way through runs the rest.
 *
 * @phpstan-import-type ColumnSpec from MigrationSchema
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20271001120000 extends AbstractMigration
{
    private const string PRODUCTS = 'hive_catalog_products';

    private const string SYNCS = 'hive_catalog_product_syncs';

    /**
     * @var array<string, ColumnSpec>
     */
    private const array ORIGIN_COLUMNS = [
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
    ];

    /**
     * @var array<string, TableSpec>
     */
    private const array TABLES = [
        self::SYNCS => [
            'columns' => [
                'product_id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'checksum' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'seen_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['product_id'],
            'foreignKeys' => [
                'FK_3071C68D4584665A' => ['product_id', self::PRODUCTS, 'id', 'CASCADE'],
            ],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.11: products that come from another system.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (MigrationSchema::startsAtOne($schema, 'fw_forms')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $this->abortIf(! $schema->hasTable(self::PRODUCTS), self::PRODUCTS . ' does not exist: earlier migrations have not run.');

        $to = $schema->hasTable(self::SYNCS) ? $schema : MigrationSchema::withTables($schema, self::TABLES, $this->tableOptions($schema->getTable(self::PRODUCTS)));
        if (! $schema->getTable(self::PRODUCTS)->hasColumn('source')) {
            $to = MigrationSchema::withColumns($to, self::PRODUCTS, self::ORIGIN_COLUMNS);
            $to = MigrationSchema::withKeys($to, self::PRODUCTS, [
                'hive_catalog_product_source' => ['source'],
            ], []);
        }
        $this->migrateTo($schema, $to);
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.11 cannot be folded back into 0.10; restore a database backup instead.');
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
