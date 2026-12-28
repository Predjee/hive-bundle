<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S30Commerce;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

final class Version20280701120000 extends AbstractMigration
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: a change of a payment or refund that was interrupted is finished later, and a reference belongs to one payment.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if ($schema->getTable('hive_refunds')->hasColumn('told_at')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $to = clone $schema;
        $payments = $to->getTable('hive_submission_payment');
        $payments->addColumn('checkout_url', Types::TEXT)->setNotnull(false);
        $payments->addColumn('follow_up', Types::JSON)->setNotnull(false);
        $payments->addColumn('checked_at', Types::DATETIME_IMMUTABLE)->setNotnull(false);
        $payments->dropIndex('hive_submission_payment_reference_idx');
        $payments->addUniqueIndex(['provider', 'provider_reference'], 'hive_submission_payment_reference');
        $to->getTable('hive_refunds')->addColumn('told_at', Types::DATETIME_IMMUTABLE)->setNotnull(false);
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
        $this->addSql("UPDATE hive_refunds SET told_at = COALESCE(settled_at, requested_at) WHERE status = 'refunded'");
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('This would forget which payments still have to be finished; restore a database backup instead.');
    }
}
