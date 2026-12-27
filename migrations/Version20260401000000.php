<?php

declare(strict_types=1);

namespace Yiggle\FormWizardBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration\MigrationSchema;

/**
 * Made the tables of 0.4.2 on a new database until 1.0, where each slice makes its own. It stays, as sites have it on record.
 */
final class Version20260401000000 extends AbstractMigration
{
    #[\Override]
    public function getDescription(): string
    {
        return 'Yiggle Hive 0.4.2: nothing to do any more, as a new database gets the tables of each part.';
    }

    #[\Override]
    public function up(Schema $schema): void
    {
        MigrationSchema::nothingToDo($this->platform, $this->addSql(...));
    }

    #[\Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('There is nothing before 0.4.2; restore a database backup instead.');
    }
}
