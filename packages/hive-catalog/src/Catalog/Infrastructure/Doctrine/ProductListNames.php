<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * How the product list finds and names a product across languages: a product that has no name yet in the language of the list is still
 * recognised by the name it has elsewhere.
 *
 * @internal
 */
final readonly class ProductListNames
{
    /**
     * The name in any language, the article number, or that of a variant.
     */
    private const string MATCHES = 'LOWER(product.sku) LIKE :search'
        . ' OR EXISTS (SELECT anyName.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\ValueRow anyName, Yiggle\\Hive\\Catalog\\Domain\\Model\\Attribute anyNameProperty'
        . ' WHERE anyName.ownerId = product.id AND anyName.attribute = anyNameProperty AND anyNameProperty.code = :name AND LOWER(anyName.stringValue) LIKE :search)'
        . ' OR EXISTS (SELECT numbered.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Variant numbered WHERE numbered.product = product AND LOWER(numbered.sku) LIKE :search)';

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<string>|null $ids what a search engine found; what the database finds by name or number is added to that
     */
    public function search(QueryBuilder $query, string $search, ?array $ids): void
    {
        $query->andWhere($ids === null ? self::MATCHES : 'product.id IN (:ids) OR ' . self::MATCHES)
            ->setParameter('name', Attribute::NAME)
            ->setParameter('search', '%' . addcslashes(mb_strtolower($search), '%_\\') . '%');
        if ($ids !== null) {
            $query->setParameter('ids', $ids === [] ? [''] : $ids);
        }
    }

    /**
     * @param array<array-key, mixed> $rows with an id and the productName in the list's language
     *
     * @return array<string, string> by product id; without a name in the list's language, the name in another
     */
    public function of(array $rows): array
    {
        $names = array_filter(array_map(strval(...), array_column($rows, 'productName', 'id')), static fn (string $name): bool => $name !== '');

        return $names + $this->elsewhere(array_values(array_diff(array_map(strval(...), array_column($rows, 'id')), array_map(strval(...), array_keys($names)))));
    }

    /**
     * @param list<string> $productIds
     *
     * @return array<string, string> the name in another language, by product id
     */
    private function elsewhere(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $rows = $this->entityManager->createQueryBuilder()
            ->select('name.ownerId AS id', 'name.stringValue AS value')
            ->from(ValueRow::class, 'name')
            ->join('name.attribute', 'property')
            ->where('name.ownerId IN (:ids)')
            ->andWhere('property.code = :code')
            ->andWhere("name.stringValue <> ''")
            ->orderBy('name.locale', 'DESC')
            ->setParameter('ids', $productIds)
            ->setParameter('code', Attribute::NAME)
            ->getQuery()
            ->getArrayResult();

        return array_map(strval(...), array_column($rows, 'value', 'id'));
    }
}
