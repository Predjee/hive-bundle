<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration;

use Doctrine\Migrations\DependencyFactory;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * @internal
 */
final readonly class MigrationsCheck implements SetupCheckInterface
{
    private const string LABEL = 'Database migrations';

    /**
     * Released migrations keep the namespace of the bundle's former name.
     */
    private const array NAMESPACES = ['Yiggle\\FormWizardBundle\\Migrations\\', 'Yiggle\\Hive\\Migrations\\', 'Yiggle\\Hive\\Tables\\'];

    public function __construct(
        private ?DependencyFactory $migrations,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if ($this->migrations === null) {
            return [CheckResult::error(self::LABEL, 'DoctrineMigrationsBundle is not installed; install doctrine/doctrine-migrations-bundle so the bundle can register its migrations.')];
        }

        try {
            $registered = $this->bundleVersions($this->migrations->getMigrationRepository()->getMigrations()->getItems());
            if ($registered === []) {
                return [CheckResult::error(self::LABEL, 'The bundle migrations are not found; a "Yiggle\FormWizardBundle\Migrations" or "Yiggle\Hive\Migrations" entry in doctrine_migrations.migrations_paths points elsewhere. Remove it; the bundle registers its migrations itself.')];
            }

            $pending = self::stillToRun(
                $this->bundleVersions($this->migrations->getMigrationStatusCalculator()->getNewMigrations()->getItems()),
                $this->bundleVersions($this->migrations->getMetadataStorage()->getExecutedMigrations()->getItems()),
            );
        } catch (\Throwable $e) {
            return [CheckResult::error(self::LABEL, 'Could not read the migration status: ' . $e->getMessage())];
        }

        if ($pending !== []) {
            return [CheckResult::error(self::LABEL, \sprintf('%d bundle migration(s) not executed (%s); run bin/console doctrine:migrations:migrate.', \count($pending), implode(', ', $pending)))];
        }

        return [CheckResult::ok(self::LABEL, \sprintf('All %d bundle migration(s) executed.', \count($registered)))];
    }

    /**
     * @param iterable<\Doctrine\Migrations\Metadata\AvailableMigration|\Doctrine\Migrations\Metadata\ExecutedMigration> $migrations
     * @return list<string>
     */
    private function bundleVersions(iterable $migrations): array
    {
        $versions = [];
        foreach ($migrations as $migration) {
            $version = (string) $migration->getVersion();
            foreach (self::NAMESPACES as $namespace) {
                if (str_starts_with($version, $namespace)) {
                    $versions[] = substr($version, \strlen($namespace));
                }
            }
        }

        return $versions;
    }

    /**
     * A migration from before 1.0 that is older than one that ran was skipped: its schema was there already, as after the baseline on
     * an older database or a host's own `doctrine:schema:create`. Doctrine does not record a skipped migration, and
     * running it again would skip it again, so only the newer ones are still to run. Those of a slice run whenever it is switched on.
     *
     * @param list<string> $pending
     * @param list<string> $executed
     *
     * @return list<string>
     */
    private static function stillToRun(array $pending, array $executed): array
    {
        if ($executed === []) {
            return $pending;
        }
        $ofSlices = array_values(array_filter($pending, self::isOfASlice(...)));
        $before = array_filter($executed, static fn (string $version): bool => ! self::isOfASlice($version));
        $latest = $before === [] ? '' : max($before);

        return [...array_values(array_filter($pending, static fn (string $version): bool => ! self::isOfASlice($version) && $version > $latest)), ...$ofSlices];
    }

    /**
     * Such as `S50Shop\Version20280501120000`.
     */
    private static function isOfASlice(string $version): bool
    {
        return str_contains($version, '\\');
    }
}
