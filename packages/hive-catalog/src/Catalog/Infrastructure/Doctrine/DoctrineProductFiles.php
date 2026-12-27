<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Application\Product\ProductFilesInterface;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * @internal
 */
final readonly class DoctrineProductFiles implements ProductFilesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function of(array $productOf, string $locale): array
    {
        if ($productOf === []) {
            return [];
        }
        $rows = $this->files()
            ->select('row.ownerId AS owner', 'row.locale AS locale', 'row.referenceId AS media')
            ->andWhere('row.ownerId IN (:owners)')
            ->setParameter('owners', array_values(array_unique([...array_map(strval(...), array_keys($productOf)), ...array_values($productOf)])))
            ->orderBy('row.position', 'ASC')
            ->getQuery()
            ->getArrayResult();
        $files = [];
        foreach ($rows as $row) {
            $files[(string) $row['owner']][(string) $row['locale']][] = (int) $row['media'];
        }
        $inLocale = array_map(static fn (array $locales): array => $locales[$locale] ?? array_first($locales), $files);

        return array_filter(array_map(static fn (string $item): array => $inLocale[$item] ?? $inLocale[$productOf[$item]] ?? [], array_combine(array_map(strval(...), array_keys($productOf)), array_map(strval(...), array_keys($productOf)))));
    }

    #[\Override]
    public function isSold(int $mediaId): bool
    {
        return $this->files()
            ->select('row.id')
            ->andWhere('row.referenceId = :media')
            ->setParameter('media', (string) $mediaId)
            ->setMaxResults(1)
            ->getQuery()
            ->getScalarResult() !== [];
    }

    private function files(): QueryBuilder
    {
        return $this->entityManager->createQueryBuilder()
            ->from(ValueRow::class, 'row')
            ->join('row.product', 'product')
            ->join(ProductTypeAttribute::class, 'property', 'WITH', 'property.productType = product.productType AND property.attribute = row.attribute')
            ->where('property.role = :download')
            ->andWhere("row.referenceKind = 'media'")
            ->setParameter('download', AttributeRole::Download);
    }
}
