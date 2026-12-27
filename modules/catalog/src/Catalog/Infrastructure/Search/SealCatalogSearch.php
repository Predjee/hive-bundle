<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Search;

use CmsIg\Seal\EngineInterface;
use CmsIg\Seal\Search\Condition\Condition;
use CmsIg\Seal\Search\Facet\Facet;
use CmsIg\Seal\Search\SearchBuilder;
use Yiggle\Hive\Catalog\Application\Channel\ProductChannels;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogSort;
use Yiggle\Hive\Catalog\Application\Search\SearchNumbers;

/**
 * @internal
 */
final readonly class SealCatalogSearch implements CatalogSearchInterface
{
    public function __construct(
        private SearchNumbers $numbers,
        private ProductChannels $channels,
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
            ->limit($query->paging->limit)
            ->offset($query->paging->offset);
        $this->filter($search, $query);
        $this->sort($search, $query);
        if ($query->filters->facets !== []) {
            $search->addFacet(Facet::count(CatalogIndexFields::VALUES));
        }
        $search->addFacet(Facet::count(CatalogIndexFields::PRODUCT_TYPE));
        foreach ($this->spanFields($query) as $field) {
            $search->addFacet(Facet::minMax($field));
        }
        $result = $search->getResult();
        $ids = [];
        foreach ($result as $document) {
            $ids[] = (string) $document[CatalogIndexFields::PRODUCT];
        }

        $types = $result->facets()[CatalogIndexFields::PRODUCT_TYPE]['count'] ?? [];

        return new CatalogResult($ids, $result->total(), $this->countsOf($query, $result->facets()), \is_array($types) ? array_map(intval(...), $types) : [], $this->spansOf($query, $result->facets()));
    }

    /**
     * Without an order the engine puts the best match first.
     */
    private function sort(SearchBuilder $search, CatalogQuery $query): void
    {
        if ($query->sort->by !== CatalogSort::BEST_MATCH || trim((string) $query->text) === '') {
            $search->addSortBy($this->sortField($query->sort->by), $query->sort->descending ? 'desc' : 'asc');
        }
    }

    /**
     * @return array<string, string> index field by property code
     */
    private function spanFields(CatalogQuery $query): array
    {
        $fields = [];
        foreach ($query->filters->spans as $code) {
            $field = $this->numbers->field($code);
            if ($field !== null) {
                $fields[$code] = $field;
            }
        }

        return $fields;
    }

    /**
     * Each number's lowest and highest value as if the visitor had not narrowed it, so a slider keeps its ends.
     *
     * @param array<string, mixed> $facets of the search with every filter
     *
     * @return array<string, array{min: int, max: int}>
     */
    private function spansOf(CatalogQuery $query, array $facets): array
    {
        $spans = [];
        foreach ($this->spanFields($query) as $code => $field) {
            $span = isset($query->filters->ranges[$code]) ? $this->spanWithout($query, $code, $field) : ($facets[$field] ?? null);
            if (\is_array($span) && is_numeric($span['min'] ?? null) && is_numeric($span['max'] ?? null)) {
                $spans[$code] = [
                    'min' => (int) floor((float) $span['min']),
                    'max' => (int) ceil((float) $span['max']),
                ];
            }
        }

        return $spans;
    }

    /**
     * Each property's choices counted as if none of its own choices were made, as shops count them: ticking *Black*
     * keeps *Red* at the number of red products, and ticking *Red* too adds those.
     *
     * @param array<string, mixed> $facets of the search with every filter
     *
     * @return array<string, array<string, int>>
     */
    private function countsOf(CatalogQuery $query, array $facets): array
    {
        $counts = self::facets($facets, $query->filters->facets);
        foreach (array_keys($query->filters->choices) as $code) {
            if (\in_array($code, $query->filters->facets, true)) {
                $counts[$code] = $this->countsWithout($query, $code);
            }
        }

        return $counts;
    }

    /**
     * @return array<string, int> by choice code
     */
    private function countsWithout(CatalogQuery $query, string $code): array
    {
        \assert($this->engine !== null);
        $search = $this->engine->createSearchBuilder(CatalogIndexFields::INDEX)
            ->addFilter(Condition::equal(CatalogIndexFields::LOCALE, $query->locale))
            ->limit(1)
            ->addFacet(Facet::count(CatalogIndexFields::VALUES));
        $this->filter($search, $query, $code);

        return self::facets($search->getResult()->facets(), [$code])[$code] ?? [];
    }

    private function spanWithout(CatalogQuery $query, string $code, string $field): mixed
    {
        \assert($this->engine !== null);
        $search = $this->engine->createSearchBuilder(CatalogIndexFields::INDEX)
            ->addFilter(Condition::equal(CatalogIndexFields::LOCALE, $query->locale))
            ->limit(1)
            ->addFacet(Facet::minMax($field));
        $this->filter($search, $query, $code);

        return $search->getResult()->facets()[$field] ?? null;
    }

    /**
     * @param string|null $without the property whose choices or bounds are left out
     */
    private function filter(SearchBuilder $search, CatalogQuery $query, ?string $without = null): void
    {
        $conditions = [
            ...($query->filters->shownOnly ? $this->shownHere() : []),
            ...($query->text !== null && trim($query->text) !== '' ? [Condition::search(trim($query->text))] : []),
            ...($query->filters->availableOnly ? [Condition::equal(CatalogIndexFields::AVAILABLE, true)] : []),
            ...($query->categoryId !== null ? [Condition::equal(CatalogIndexFields::CATEGORIES, $query->categoryId)] : []),
            ...self::fitting($query),
        ];
        foreach (array_diff_key($query->filters->choices, [
            (string) $without => true,
        ]) as $code => $values) {
            $conditions[] = Condition::in(CatalogIndexFields::VALUES, array_map(static fn (string $value): string => CatalogIndexFields::token((string) $code, $value), $values));
        }
        foreach (array_diff_key($query->filters->ranges, [
            (string) $without => true,
        ]) as $code => $bounds) {
            array_push($conditions, ...$this->range($code, $bounds));
        }
        foreach ($conditions as $condition) {
            $search->addFilter($condition);
        }
    }

    /**
     * @return list<object>
     */
    private function shownHere(): array
    {
        $channel = $this->channels->current();

        return [Condition::equal(CatalogIndexFields::SHOWN, true), ...($channel === null ? [] : [Condition::equal(CatalogIndexFields::CHANNELS, $channel)])];
    }

    /**
     * What names the one a visitor has, and what fits everything.
     *
     * @return list<object>
     */
    private static function fitting(CatalogQuery $query): array
    {
        $conditions = [];
        foreach ($query->filters->fits as $code => $subject) {
            $conditions[] = Condition::in(CatalogIndexFields::FITS, [CatalogIndexFields::token($code, $subject->id), CatalogIndexFields::token($code, CatalogIndexFields::EVERYTHING)]);
        }

        return $conditions;
    }

    /**
     * By name, or by a filterable number's lowest value; a number that is no longer filterable sorts by name.
     */
    private function sortField(string $by): string
    {
        return (\in_array($by, [CatalogSort::NAME, CatalogSort::BEST_MATCH], true) ? null : $this->numbers->sortField($by)) ?? CatalogIndexFields::NAME;
    }

    /**
     * @param array{min: ?int, max: ?int} $bounds
     *
     * @return list<object>
     */
    private function range(string $code, array $bounds): array
    {
        $field = $this->numbers->field($code);
        if ($field === null) {
            return [];
        }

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
