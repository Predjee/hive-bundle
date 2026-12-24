<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Search\CatalogFilterSelection;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * Reads a visitor's filters from a request (`filter[colour][]=red`, `range[paper][min]=200`) into a query, and turns
 * a result's counts into the filter block. Bounds are entered as they are stored: whole numbers.
 *
 * @internal
 */
final readonly class CatalogFilters
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeTypeRegistry $types,
    ) {
    }

    /**
     * @param array<array-key, mixed> $choices from the request's `filter`
     * @param array<array-key, mixed> $ranges  from the request's `range`
     */
    public function query(string $locale, ?string $text, ?string $categoryId, array $choices, array $ranges, int $limit, int $offset): CatalogQuery
    {
        $kinds = $this->filterable();
        $chosen = [];
        $bounds = [];
        foreach (array_keys(array_filter($kinds, static fn (FilterKind $kind): bool => $kind === FilterKind::Choice)) as $code) {
            $chosen[$code] = \is_array($choices[$code] ?? null) ? array_values(array_intersect($this->choiceCodes((string) $code), array_filter($choices[$code], is_string(...)))) : [];
        }
        foreach (array_keys(array_filter($kinds, static fn (FilterKind $kind): bool => $kind === FilterKind::Range)) as $code) {
            $bounds[$code] = self::bounds($ranges[$code] ?? null);
        }

        $selection = new CatalogFilterSelection(array_filter($chosen), array_filter($bounds, static fn (array $bound): bool => $bound !== [
            'min' => null,
            'max' => null,
        ]), array_keys($chosen));

        return new CatalogQuery($locale, $text, $categoryId, $selection, paging: new CatalogPaging($limit, $offset));
    }

    /**
     * @return array{min: ?int, max: ?int}
     */
    private static function bounds(mixed $range): array
    {
        $range = \is_array($range) ? $range : [];

        return [
            'min' => is_numeric($range['min'] ?? null) ? (int) $range['min'] : null,
            'max' => is_numeric($range['max'] ?? null) ? (int) $range['max'] : null,
        ];
    }

    /**
     * @return list<CatalogFilter>
     */
    public function block(CatalogQuery $query, CatalogResult $result): array
    {
        $filters = [];
        foreach ($this->attributes->all() as $attribute) {
            $kind = $this->kind($attribute);
            $label = $attribute->getLabels()->in($query->locale) ?? $attribute->getLabels()->first();
            $code = $attribute->getCode()->value;
            if ($kind === FilterKind::Range) {
                $filters[] = new CatalogFilter($code, $label, CatalogFilter::RANGE, min: self::bound($query->filters->ranges[$code]['min'] ?? null), max: self::bound($query->filters->ranges[$code]['max'] ?? null));
            }
            if ($kind === FilterKind::Choice && $attribute->getChoices() !== []) {
                $filters[] = new CatalogFilter($code, $label, CatalogFilter::CHOICE, $this->choices($attribute, $query, $result));
            }
        }

        return $filters;
    }

    /**
     * @return array<string, array{label: string, count: int, selected: bool}>
     */
    private function choices(Attribute $attribute, CatalogQuery $query, CatalogResult $result): array
    {
        $code = $attribute->getCode()->value;
        $choices = [];
        foreach ($attribute->getChoices() as $choice) {
            $choices[$choice->getCode()] = [
                'label' => $choice->getLabels()->in($query->locale) ?? $choice->getLabels()->first(),
                'count' => $result->facets[$code][$choice->getCode()] ?? 0,
                'selected' => \in_array($choice->getCode(), $query->filters->choices[$code] ?? [], true),
            ];
        }

        return $choices;
    }

    /**
     * @return array<string, FilterKind> by code
     */
    private function filterable(): array
    {
        $kinds = [];
        foreach ($this->attributes->all() as $attribute) {
            $kind = $this->kind($attribute);
            if ($kind !== FilterKind::None) {
                $kinds[$attribute->getCode()->value] = $kind;
            }
        }

        return $kinds;
    }

    /**
     * Only codes of the property's own choices reach the search engine.
     *
     * @return list<string>
     */
    private function choiceCodes(string $code): array
    {
        $attribute = array_find($this->attributes->all(), static fn (Attribute $one): bool => $one->getCode()->value === $code);

        return $attribute === null ? [] : array_map(static fn (AttributeOption $choice): string => $choice->getCode(), $attribute->getChoices());
    }

    private function kind(Attribute $attribute): FilterKind
    {
        return $attribute->getFiltering()->isOn() && $this->types->has($attribute->getType()) ? $this->types->get($attribute->getType())->filterKind($attribute->getSettings()) : FilterKind::None;
    }

    private static function bound(?int $bound): ?string
    {
        return $bound === null ? null : (string) $bound;
    }
}
