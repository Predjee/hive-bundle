<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Search\CatalogFilterSelection;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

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
        private StockRepositoryInterface $stock,
        private ProductTypeRepositoryInterface $productTypes,
        private TranslatorInterface $translator,
        private AddedNumberFilters $added,
    ) {
    }

    /**
     * @param list<string>|null $offered the filters the page offers, null for every one
     */
    public function query(string $locale, ?string $text, ?string $categoryId, VisitorFilters $visitor, CatalogPaging $paging, ?array $offered = null): CatalogQuery
    {
        $choices = $visitor->choices;
        $ranges = $visitor->ranges;
        $kinds = self::within($this->filterable(), $offered);
        $chosen = [];
        $bounds = [];
        foreach (array_keys(array_filter($kinds, static fn (FilterKind $kind): bool => $kind === FilterKind::Choice)) as $code) {
            $chosen[$code] = \is_array($choices[$code] ?? null) ? array_values(array_intersect($this->choiceCodes((string) $code), array_filter($choices[$code], is_string(...)))) : [];
        }
        foreach (array_keys(array_filter($kinds, static fn (FilterKind $kind): bool => $kind === FilterKind::Range)) as $code) {
            $bounds[$code] = self::bounds($ranges[$code] ?? null);
        }
        $bounds = $this->added->bounds($ranges, $offered) + $bounds;

        $selection = new CatalogFilterSelection(array_filter($chosen), array_filter($bounds, static fn (array $bound): bool => $bound !== [
            'min' => null,
            'max' => null,
        ]), array_keys($chosen), availableOnly: $visitor->availableOnly && self::offers($offered, CatalogFilter::AVAILABLE), spans: array_keys($bounds));

        return new CatalogQuery($locale, $text, $categoryId, $selection, $this->added->sort($visitor->sort), $paging);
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
     * Only what the products found can be filtered on: choices that would still find some of them, and numbers their
     * types hold. A ticked choice stays, so it can be unticked; in the property the visitor chose in, a choice counts
     * as if that choice were not made, so a second one can be added.
     *
     * @param list<string>|null $offered the filters the page offers, null for every one
     *
     * @return list<CatalogFilter>
     */
    public function block(CatalogQuery $query, CatalogResult $result, ?array $offered = null): array
    {
        $attributes = array_filter($this->attributes->all(), static fn (Attribute $attribute): bool => self::offers($offered, $attribute->getCode()->value));
        $filters = [...$this->added->block($query, $result, $offered), ...array_filter(array_map(fn (Attribute $attribute): ?CatalogFilter => $this->filterOf($attribute, $query, $result), $attributes))];
        if ($this->stock->anyCounted() && self::offers($offered, CatalogFilter::AVAILABLE)) {
            $filters[] = new CatalogFilter(CatalogFilter::AVAILABLE, $this->translator->trans('yiggle_hive.catalog.availability', [], 'yiggle_hive', $query->locale), CatalogFilter::AVAILABLE, [
                'yes' => [
                    'label' => $this->translator->trans('yiggle_hive.catalog.available_only', [], 'yiggle_hive', $query->locale),
                    'count' => $result->total,
                    'selected' => $query->filters->availableOnly,
                ],
            ]);
        }

        return $filters;
    }

    /**
     * @return array<string, array{label: string, count: int, selected: bool}>
     */
    private function choices(Attribute $attribute, CatalogQuery $query, CatalogResult $result): array
    {
        $code = $attribute->getCode()->value;
        $ticked = array_fill_keys($query->filters->choices[$code] ?? [], true);
        $choices = [];
        foreach ($attribute->getChoices() as $choice) {
            $count = $result->facets[$code][$choice->getCode()] ?? 0;
            $selected = isset($ticked[$choice->getCode()]);
            // A choice that would find nothing is left out; a ticked one stays, so it can be unticked.
            if ($count > 0 || $selected) {
                $choices[$choice->getCode()] = [
                    'label' => $choice->getLabels()->in($query->locale) ?? $choice->getLabels()->first(),
                    'count' => $count,
                    'selected' => $selected,
                ];
            }
        }

        return $choices;
    }

    private function filterOf(Attribute $attribute, CatalogQuery $query, CatalogResult $result): ?CatalogFilter
    {
        $kind = $this->kind($attribute);
        $label = $attribute->getLabels()->in($query->locale) ?? $attribute->getLabels()->first();
        $code = $attribute->getCode()->value;
        if ($kind === FilterKind::Range) {
            return isset($query->filters->ranges[$code]) || $this->heldByFound($attribute, $result)
                ? new CatalogFilter($code, $label, CatalogFilter::RANGE, range: new CatalogRange(self::bound($query->filters->ranges[$code]['min'] ?? null), self::bound($query->filters->ranges[$code]['max'] ?? null), self::bound($result->spans[$code]['min'] ?? null), self::bound($result->spans[$code]['max'] ?? null), $attribute->getFiltering()->display()->value))
                : null;
        }
        $choices = $kind === FilterKind::Choice ? $this->choices($attribute, $query, $result) : [];

        return $choices === [] ? null : new CatalogFilter($code, $label, CatalogFilter::CHOICE, $choices);
    }

    private function heldByFound(Attribute $attribute, CatalogResult $result): bool
    {
        return array_any(array_keys($result->productTypes), fn (string $id): bool => $this->productTypes->get($id)?->find($attribute) !== null);
    }

    /**
     * @param list<string>|null $offered
     */
    private static function offers(?array $offered, string $code): bool
    {
        return $offered === null || \in_array($code, $offered, true);
    }

    /**
     * @param array<string, FilterKind> $kinds
     * @param list<string>|null         $offered
     *
     * @return array<string, FilterKind>
     */
    private static function within(array $kinds, ?array $offered): array
    {
        return $offered === null ? $kinds : array_intersect_key($kinds, array_flip($offered));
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
