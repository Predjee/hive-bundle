<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S20Forms;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

final class Version20280801120000 extends AbstractMigration
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: a reservation knows whether what is not there yet was sold to come in later.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if ($schema->getTable('hive_reservations')->hasColumn('awaited')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $to = clone $schema;
        $to->getTable('hive_reservations')->addColumn('awaited', Types::BOOLEAN)->setDefault(false);
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $to = clone $schema;
        $to->getTable('hive_reservations')->dropColumn('awaited');
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }
}
