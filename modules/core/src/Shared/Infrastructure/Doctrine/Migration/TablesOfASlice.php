<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The first migration of a slice: the tables it has in 1.0, those a site from before 1.0 does not have yet. It runs when the
 * slice is switched on, so a site has the tables it uses.
 *
 * @phpstan-import-type TableSpec from MigrationSchema
 *
 * @internal
 */
abstract class TablesOfASlice extends AbstractMigration
{
    #[\Override]
    final public function up(Schema $schema): void
    {
        $missing = array_filter($this->tables(), static fn (string $table): bool => ! $schema->hasTable($table), \ARRAY_FILTER_USE_KEY);
        if ($missing === []) {
            MigrationSchema::nothingToDo($this->platform, $this->addSql(...));

            return;
        }
        foreach (MigrationSchema::diffSql($this->sm, $this->platform, $schema, MigrationSchema::withTables($schema, $missing, $this->tableOptions($schema))) as $sql) {
            $this->addSql($sql);
        }
        if (\count($missing) === \count($this->tables())) {
            $this->fill();
        }
    }

    #[\Override]
    final public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('This would drop every record of this part; restore a database backup instead.');
    }

    /**
     * @return non-empty-array<non-empty-string, TableSpec>
     */
    abstract protected function tables(): array;

    /**
     * What the slice cannot start without.
     */
    protected function fill(): void
    {
    }

    /**
     * The charset and collation of the tables that are there, so keys between them compare alike.
     *
     * @return array<string, mixed>
     */
    private function tableOptions(Schema $schema): array
    {
        $options = $this->sm->createSchemaConfig()->getDefaultTableOptions();
        $like = array_find($schema->getTables(), static fn ($table): bool => str_starts_with($table->getObjectName()->getUnqualifiedName()->getValue(), 'hive_'));
        foreach (['charset', 'collation'] as $option) {
            if ($like?->hasOption($option) === true) {
                $options[$option] = $like->getOption($option);
            }
        }

        return $options;
    }
}
