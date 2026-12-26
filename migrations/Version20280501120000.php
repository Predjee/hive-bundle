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
 * and sales.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20280501120000 extends AbstractMigration
{
    private const string PROPERTIES = 'hive_catalog_attributes';

    private const string SALES = 'hive_shop_sales';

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

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: properties visitors do not see, and sales.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        $this->abortIf(! $schema->hasTable(self::PROPERTIES), self::PROPERTIES . ' does not exist: earlier migrations have not run.');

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
        foreach (MigrationSchema::diffSql($this->connection->createSchemaManager(), $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('1.0 cannot be folded back into 0.14; restore a database backup instead.');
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
