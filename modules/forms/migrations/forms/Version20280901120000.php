<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S20Forms;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

final class Version20280901120000 extends AbstractMigration
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: a form can wear one of the looks in the configuration.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if ($schema->getTable('hive_form_brand')->hasColumn('look')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $to = clone $schema;
        $to->getTable('hive_form_brand')->addColumn('look', Types::STRING, [
            'length' => 64,
            'notnull' => false,
        ]);
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $to = clone $schema;
        $to->getTable('hive_form_brand')->dropColumn('look');
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }
}
