<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.12 to 0.13 in one migration, as every release ships at most one: which contact sent a submission, which contacts are one
 * person, which forms make none, who may be mailed, and groups of contacts.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 */
final class Version20280201120000 extends AbstractMigration
{
    private const string SUBMISSIONS = 'hive_submission';

    private const string FORMS = 'hive_forms';

    private const string LINKS = 'hive_crm_contact_links';

    /**
     * @var array<string, TableSpec>
     */
    private const array TABLES = [
        'hive_crm_contact_groups' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'name' => [
                    Types::STRING, [
                        'length' => 100,
                    ]],
                'conditions' => [Types::JSON, []],
            ],
            'primary' => ['id'],
        ],
        'hive_crm_contact_merges' => [
            'columns' => [
                'contact_id' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'into_id' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'merged_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['contact_id'],
            'indexes' => [
                'hive_crm_contact_merges_into' => ['into_id'],
            ],
        ],
        'hive_crm_forms_without_contacts' => [
            'columns' => [
                'form_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
            ],
            'primary' => ['form_uuid'],
            'foreignKeys' => [
                'FK_8F753BC3455E54B1' => ['form_uuid', self::FORMS, 'uuid', 'CASCADE'],
            ],
        ],
        'hive_crm_made_contacts' => [
            'columns' => [
                'contact_id' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'made_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['contact_id'],
        ],
        'hive_crm_mail_consents' => [
            'columns' => [
                'id' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'contact_id' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'submission_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                        'notnull' => false,
                    ]],
                'words' => [Types::TEXT, []],
                'locale' => [
                    Types::STRING, [
                        'length' => 15,
                    ]],
                'site' => [
                    Types::STRING, [
                        'length' => 255,
                        'notnull' => false,
                    ]],
                'given_at' => [Types::DATETIME_IMMUTABLE, []],
                'withdrawn_at' => [
                    Types::DATETIME_IMMUTABLE, [
                        'notnull' => false,
                    ]],
            ],
            'primary' => ['id'],
            'indexes' => [
                'hive_crm_mail_consents_contact' => ['contact_id'],
            ],
            'foreignKeys' => [
                'FK_9563058743793BC9' => ['submission_uuid', self::SUBMISSIONS, 'uuid', 'SET NULL'],
            ],
        ],
        self::LINKS => [
            'columns' => [
                'submission_uuid' => [
                    Types::STRING, [
                        'length' => 36,
                    ]],
                'contact_id' => [
                    Types::STRING, [
                        'length' => 64,
                    ]],
                'linked_at' => [Types::DATETIME_IMMUTABLE, []],
            ],
            'primary' => ['submission_uuid'],
            'indexes' => [
                'hive_crm_contact_links_contact' => ['contact_id'],
            ],
            'foreignKeys' => [
                'FK_B2C6B8BF43793BC9' => ['submission_uuid', self::SUBMISSIONS, 'uuid', 'CASCADE'],
            ],
        ],
    ];

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.13: which contact sent a submission.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (MigrationSchema::startsAtOne($schema, 'fw_forms')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $this->abortIf(! $schema->hasTable(self::SUBMISSIONS), self::SUBMISSIONS . ' does not exist: earlier migrations have not run.');

        if (! $schema->hasTable(self::LINKS)) {
            $this->migrateTo($schema, MigrationSchema::withTables($schema, self::TABLES, $this->tableOptions($schema->getTable(self::SUBMISSIONS))));
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('0.13 cannot be folded back into 0.12; restore a database backup instead.');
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
