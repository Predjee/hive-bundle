<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tables\S50Shop;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

final class Version20280701120000 extends AbstractMigration
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 1.0: a cart remembers what was ordered instead of when.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        if ($schema->getTable('hive_shop_carts')->hasColumn('ordered_content')) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        $to = clone $schema;
        $carts = $to->getTable('hive_shop_carts');
        $carts->addColumn('ordered_content', Types::STRING)->setLength(32)->setNotnull(false);
        $carts->dropColumn('ordered_at');
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, $to) as $sql) {
            $this->addSql($sql);
        }
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('When a cart was ordered is not kept any more; restore a database backup instead.');
    }
}
