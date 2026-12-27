<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine\Migration;

use Doctrine\DBAL\Schema\AbstractAsset;
use Doctrine\DBAL\Schema\AbstractNamedObject;
use Doctrine\Migrations\Tools\Console\Command\DiffCommand;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Tools\Console\Command\SchemaTool\UpdateCommand;
use Doctrine\ORM\Tools\Console\Command\ValidateSchemaCommand;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Tables of a slice that is switched off are not mapped, and commands that compare the database with the mapping would drop
 * them with every record in it. Those commands do not see them; everything else does.
 *
 * @internal
 */
#[AutoconfigureTag('doctrine.dbal.schema_filter')]
final class TablesOutOfUse
{
    private const string PREFIX = 'hive_';

    private bool $isComparing = false;

    /**
     * @var array<string, true>|null
     */
    private ?array $mapped = null;

    public function __construct(
        private readonly ManagerRegistry $doctrine,
    ) {
    }

    /**
     * @param AbstractAsset<*>|AbstractNamedObject<*>|string $asset
     */
    public function __invoke(AbstractAsset|AbstractNamedObject|string $asset): bool
    {
        if (! $this->isComparing) {
            return true;
        }
        $name = match (true) {
            \is_string($asset) => $asset,
            $asset instanceof AbstractNamedObject => $asset->getObjectName()->toString(),
            default => $asset->getName(),
        };

        return ! str_starts_with($name, self::PREFIX) || isset($this->mapped()[$name]);
    }

    #[AsEventListener(event: ConsoleEvents::COMMAND)]
    public function onCommand(ConsoleCommandEvent $event): void
    {
        $command = $event->getCommand();
        $this->isComparing = $command instanceof ValidateSchemaCommand || $command instanceof UpdateCommand || $command instanceof DiffCommand;
    }

    /**
     * @return array<string, true>
     */
    private function mapped(): array
    {
        return $this->mapped ??= array_fill_keys(array_merge(...array_map(
            static fn (object $class): array => $class instanceof ClassMetadata ? self::tablesOf($class) : [],
            $this->doctrine->getManager()->getMetadataFactory()->getAllMetadata(),
        )), true);
    }

    /**
     * @param ClassMetadata<object> $class
     *
     * @return list<string>
     */
    private static function tablesOf(ClassMetadata $class): array
    {
        $tables = [$class->getTableName()];
        foreach ($class->associationMappings as $association) {
            if ($association->isManyToManyOwningSide()) {
                $tables[] = $association->joinTable->name;
            }
        }

        return $tables;
    }
}
