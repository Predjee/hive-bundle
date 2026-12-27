<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\AssociationMapping;
use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * The database removes the rows that hang on a removed one (`onDelete`), but Doctrine does not know: when one of those rows happens to be in
 * memory, the flush fails on "a new entity was found through the relationship". This does in memory what the database does in the tables, for the
 * bundle's own entities.
 *
 * @internal
 */
#[AsDoctrineListener(event: Events::preFlush)]
final readonly class RowsRemovedByTheDatabase
{
    private const string OURS = 'Yiggle\\Hive\\';

    public function preFlush(PreFlushEventArgs $args): void
    {
        $manager = $args->getObjectManager();
        $removed = array_values($manager->getUnitOfWork()->getScheduledEntityDeletions());
        while (($parent = array_shift($removed)) !== null) {
            array_push($removed, ...$this->follow($manager, $parent));
        }
    }

    /**
     * @return list<object> what goes along with the removed one
     */
    private function follow(EntityManagerInterface $manager, object $parent): array
    {
        $gone = [];
        foreach ($manager->getUnitOfWork()->getIdentityMap() as $class => $entities) {
            foreach (str_starts_with($class, self::OURS) ? $this->hanging($manager->getClassMetadata($class), $parent) : [] as $field => $onDelete) {
                $children = array_filter($entities, fn (?object $entity): bool => $entity !== null && $this->hangsOn($manager, $entity, $field, $parent));
                $gone = [...$gone, ...$this->apply($manager, $field, $onDelete, array_values($children))];
            }
        }

        return $gone;
    }

    /**
     * @param ClassMetadata<object> $metadata
     *
     * @return array<string, string> what the database does, per field that may point at the removed one
     */
    private function hanging(ClassMetadata $metadata, object $parent): array
    {
        $fields = array_filter(
            $metadata->getAssociationMappings(),
            static fn (AssociationMapping $mapping): bool => $mapping->isToOneOwningSide() && $parent instanceof $mapping->targetEntity,
        );

        return array_filter(array_map(
            static fn (AssociationMapping $mapping): string => $mapping->isToOneOwningSide() ? strtoupper($mapping->joinColumns[0]->onDelete ?? '') : '',
            $fields,
        ), static fn (string $onDelete): bool => \in_array($onDelete, ['CASCADE', 'SET NULL'], true));
    }

    private function hangsOn(EntityManagerInterface $manager, object $entity, string $field, object $parent): bool
    {
        return ! $manager->getUnitOfWork()->isScheduledForDelete($entity)
            && ! $manager->getUnitOfWork()->isUninitializedObject($entity)
            && $manager->getClassMetadata($entity::class)->getFieldValue($entity, $field) === $parent;
    }

    /**
     * @param list<object> $children
     *
     * @return list<object>
     */
    private function apply(EntityManagerInterface $manager, string $field, string $onDelete, array $children): array
    {
        foreach ($children as $child) {
            if ($onDelete === 'CASCADE') {
                $manager->remove($child);
            } else {
                $manager->getClassMetadata($child::class)->setFieldValue($child, $field, null);
            }
        }

        return $onDelete === 'CASCADE' ? $children : [];
    }
}
