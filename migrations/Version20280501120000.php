<?php

declare(strict_types=1);

namespace Yiggle\Hive\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * 0.14 to 1.0 in one migration, as every release ships at most one: a property of the catalogue that visitors do not see.
 */
final class Version20280501120000 extends AbstractMigration
{
    private const string PROPERTIES = 'hive_catalog_attributes';

    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: properties visitors do not see.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        $this->abortIf(! $schema->hasTable(self::PROPERTIES), self::PROPERTIES . ' does not exist: earlier migrations have not run.');

        if ($schema->getTable(self::PROPERTIES)->hasColumn('shown')) {
            return;
        }
        $to = MigrationSchema::withColumns($schema, self::PROPERTIES, [
            'shown' => [
                Types::BOOLEAN, [
                    'default' => true,
                ]],
        ]);
        foreach (MigrationSchema::diffSql($this->connection->createSchemaManager(), $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('1.0 cannot be folded back into 0.14; restore a database backup instead.');
    }
}
