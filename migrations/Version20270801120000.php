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
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20270801120000 extends AbstractMigration
{
    private const string FORMS = 'hive_forms';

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
            ],
            'primary' => ['item_id'],
            'indexes' => [
                'hive_shop_terms_product' => ['product_id'],
            ],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.10: the shop.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        $this->abortIf(! $schema->hasTable(self::FORMS), self::FORMS . ' does not exist: earlier migrations have not run.');

        $missing = array_filter(self::SHOP_TABLES, static fn (string $table): bool => ! $schema->hasTable($table), \ARRAY_FILTER_USE_KEY);
        if ($missing !== []) {
            $this->migrateTo($schema, MigrationSchema::withTables($schema, $missing, $this->tableOptions($schema->getTable(self::FORMS))));
        }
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
