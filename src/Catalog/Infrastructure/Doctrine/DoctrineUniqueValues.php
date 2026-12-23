<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Application\Product\UniqueValuesInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * @internal
 */
final readonly class DoctrineUniqueValues implements UniqueValuesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function takenElsewhere(Attribute $attribute, string $locale, StoredValue $value, string $ownerId): bool
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('COUNT(row.id)')
            ->from(ValueRow::class, 'row')
            ->where('row.attribute = :attribute')
            ->andWhere('row.locale = :locale')
            ->andWhere('row.ownerId != :owner');
        match ($value->kind) {
            StorageKind::String => $query->andWhere('row.stringValue = :value'),
            StorageKind::Integer => $query->andWhere('row.integerValue = :value'),
            default => throw new \LogicException(\sprintf('A unique value cannot be of kind "%s".', $value->kind->value)),
        };

        return (int) $query
            ->setParameter('attribute', $attribute->getId())
            ->setParameter('locale', $locale)
            ->setParameter('owner', $ownerId)
            ->setParameter('value', $value->kind === StorageKind::Integer ? (string) $value->asInteger() : $value->asString())
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
