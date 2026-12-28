<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S30Commerce;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

final class Version20280901120000 extends AbstractMigration
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: a refund of an order that was paid by transfer or by hand has no payment.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if (! $schema->getTable('hive_refunds')->getColumn('payment_id')->getNotnull()) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $to = clone $schema;
        $to->getTable('hive_refunds')->getColumn('payment_id')->setNotnull(false);
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('A refund paid back by hand has no payment to go back to; restore a database backup instead.');
    }
}
