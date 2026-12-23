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

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.9: a count of the mails of the last day.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        $this->abortIf(! $schema->hasTable(self::FORMS), self::FORMS . ' does not exist: earlier migrations have not run.');

        if (! $schema->hasTable(self::MAIL_VOLUME)) {
            $this->migrateTo($schema, MigrationSchema::withTables($schema, [
                self::MAIL_VOLUME => self::MAIL_VOLUME_TABLE,
            ], $this->tableOptions($schema->getTable(self::FORMS))));
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.9 cannot be folded back into 0.8; restore a database backup instead.');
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
