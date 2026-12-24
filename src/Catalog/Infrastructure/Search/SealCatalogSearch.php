<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Search;

use CmsIg\Seal\EngineInterface;
use CmsIg\Seal\Search\Condition\Condition;
use CmsIg\Seal\Search\Facet\Facet;
use CmsIg\Seal\Search\SearchBuilder;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogSort;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * @internal
 */
final readonly class SealCatalogSearch implements CatalogSearchInterface
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private ?EngineInterface $engine = null,
    ) {
    }

    #[\Override]
    public function available(): bool
    {
        return $this->engine !== null;
    }

    #[\Override]
    public function search(CatalogQuery $query): CatalogResult
    {
        if ($this->engine === null) {
            return CatalogResult::none();
        }
        $search = $this->engine->createSearchBuilder(CatalogIndexFields::INDEX)
            ->addFilter(Condition::equal(CatalogIndexFields::LOCALE, $query->locale))
            ->addSortBy($this->sortField($query->sort->by), $query->sort->descending ? 'desc' : 'asc')
            ->limit($query->paging->limit)
            ->offset($query->paging->offset);
        $this->filter($search, $query);
        if ($query->filters->facets !== []) {
            $search->addFacet(Facet::count(CatalogIndexFields::VALUES));
        }
        $search->addFacet(Facet::count(CatalogIndexFields::PRODUCT_TYPE));
        $result = $search->getResult();
        $ids = [];
        foreach ($result as $document) {
            $ids[] = (string) $document[CatalogIndexFields::PRODUCT];
        }

        $types = $result->facets()[CatalogIndexFields::PRODUCT_TYPE]['count'] ?? [];

        return new CatalogResult($ids, $result->total(), self::facets($result->facets(), $query->filters->facets), \is_array($types) ? array_map(intval(...), $types) : []);
    }

    private function filter(SearchBuilder $search, CatalogQuery $query): void
    {
        $conditions = [
            ...($query->text !== null && trim($query->text) !== '' ? [Condition::search(trim($query->text))] : []),
            ...($query->filters->shownOnly ? [Condition::equal(CatalogIndexFields::SHOWN, true)] : []),
            ...($query->filters->availableOnly ? [Condition::equal(CatalogIndexFields::AVAILABLE, true)] : []),
            ...($query->categoryId !== null ? [Condition::equal(CatalogIndexFields::CATEGORIES, $query->categoryId)] : []),
        ];
        foreach ($query->filters->choices as $code => $values) {
            $conditions[] = Condition::in(CatalogIndexFields::VALUES, array_map(static fn (string $value): string => CatalogIndexFields::token($code, $value), $values));
        }
        foreach ($query->filters->ranges as $code => $bounds) {
            array_push($conditions, ...$this->range($code, $bounds));
        }
        foreach ($conditions as $condition) {
            $search->addFilter($condition);
        }
    }

    /**
     * By name, or by a filterable number's lowest value; a number that is no longer filterable sorts by name.
     */
    private function sortField(string $by): string
    {
        $slot = $by === CatalogSort::NAME ? null : $this->slotOf($by);

        return $slot === null ? CatalogIndexFields::NAME : CatalogIndexFields::sortNumber($slot);
    }

    private function slotOf(string $code): ?int
    {
        return $this->attributes->getByCode($code)?->getFiltering()->searchSlot();
    }

    /**
     * @param array{min: ?int, max: ?int} $bounds
     *
     * @return list<object>
     */
    private function range(string $code, array $bounds): array
    {
        $slot = $this->slotOf($code);
        if ($slot === null) {
            return [];
        }
        $field = CatalogIndexFields::number($slot);

        return [
            ...($bounds['min'] !== null ? [Condition::greaterThanEqual($field, $bounds['min'])] : []),
            ...($bounds['max'] !== null ? [Condition::lessThanEqual($field, $bounds['max'])] : []),
        ];
    }

    /**
     * @param array<string, mixed> $facets
     * @param list<string>         $codes
     *
     * @return array<string, array<string, int>>
     */
    private static function facets(array $facets, array $codes): array
    {
        $counts = $facets[CatalogIndexFields::VALUES]['count'] ?? [];
        $grouped = [];
        foreach (\is_array($counts) ? $counts : [] as $token => $count) {
            [$code, $value] = array_pad(explode(':', (string) $token, 2), 2, '');
            if (\in_array($code, $codes, true)) {
                $grouped[$code][$value] = (int) $count;
            }
        }

        return $grouped;
    }
}
