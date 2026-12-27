<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.13 to 0.14 in one migration, as every release ships at most one: the keys to customer accounts, and which forms show there.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20280301120000 extends AbstractMigration
{
    private const string FORMS = 'hive_forms';

    private const string KEYS = 'hive_account_keys';

    /**
     * @var array<string, TableSpec>
     */
    private const array TABLES = [
        self::KEYS => [
            'columns' => [
                'hash' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'kind' => [
                    Types::STRING, [
                        'length' => 10,
                    ]],
                'contact_id' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'expires_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['hash'],
            'indexes' => [
                'hive_account_keys_expires' => ['expires_at'],
            ],
        ],
        'hive_account_shown_forms' => [
            'columns' => [
                'form_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
            ],
            'primary' => ['form_uuid'],
            'foreignKeys' => [
                'FK_166438AA455E54B1' => ['form_uuid', self::FORMS, 'uuid', 'CASCADE'],
            ],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.14: customer accounts.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (MigrationSchema::startsAtOne($schema, 'fw_forms')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $this->abortIf(! $schema->hasTable(self::FORMS), self::FORMS . ' does not exist: earlier migrations have not run.');

        if (! $schema->hasTable(self::KEYS)) {
            $this->migrateTo($schema, MigrationSchema::withTables($schema, self::TABLES, $this->tableOptions($schema->getTable(self::FORMS))));
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.14 cannot be folded back into 0.13; restore a database backup instead.');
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
