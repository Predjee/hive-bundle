<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Fit\FitFilters;
use Yiggle\Hive\Catalog\Application\Search\CatalogFilterSelection;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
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
        private FilterableProperties $properties,
        private FilterChoices $choices,
        private AddedNumberFilters $added,
        private FitFilters $fits,
        private StockRepositoryInterface $stock,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<string>|null $offered the filters the page offers, null for every one
     */
    public function query(string $locale, ?string $text, ?string $categoryId, VisitorFilters $visitor, CatalogPaging $paging, ?array $offered = null): CatalogQuery
    {
        $chosen = [];
        foreach ($this->properties->ofKind(FilterKind::Choice, $offered) as $code => $attribute) {
            $chosen[$code] = $this->choices->sent($attribute, $visitor->choices[$code] ?? null);
        }
        $bounds = $this->added->bounds($visitor->ranges, $offered);
        foreach (array_keys($this->properties->ofKind(FilterKind::Range, $offered)) as $code) {
            $bounds[$code] ??= self::bounds($visitor->ranges[$code] ?? null);
        }
        $selection = new CatalogFilterSelection(array_filter($chosen), array_filter($bounds, static fn (array $bound): bool => $bound !== [
            'min' => null,
            'max' => null,
        ]), array_keys($chosen), availableOnly: $visitor->availableOnly && self::offers($offered, CatalogFilter::AVAILABLE), spans: array_keys($bounds))->thatFit($this->fits->chosen($visitor->fits, $offered, $locale));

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
        $filters = [
            ...$this->fits->block($query, $result, fn (Attribute $attribute): bool => $this->heldByFound($attribute, $result), $offered),
            ...$this->added->block($query, $result, $offered),
            ...array_values(array_filter(array_map(fn (Attribute $attribute): ?CatalogFilter => $this->filterOf($attribute, $query, $result), $this->properties->offered($offered)))),
        ];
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
        $counts = $result->facets[$code] ?? [];
        $ticked = $query->filters->choices[$code] ?? [];
        // A choice that would find nothing is left out; a ticked one stays, so it can be unticked.
        $values = array_map(strval(...), array_keys(array_filter($counts)));
        $choices = [];
        foreach ($this->choices->labels($attribute, array_values(array_unique([...$values, ...$ticked])), $query->locale) as $value => $label) {
            $choices[(string) $value] = [
                'label' => $label,
                'count' => $counts[$value] ?? 0,
                'selected' => \in_array((string) $value, $ticked, true),
            ];
        }

        return $choices;
    }

    private function filterOf(Attribute $attribute, CatalogQuery $query, CatalogResult $result): ?CatalogFilter
    {
        $kind = $this->properties->kind($attribute);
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
        return array_any(array_keys($result->productTypes), fn (string $id): bool => $this->properties->isHeldBy($attribute, $id));
    }

    /**
     * @param list<string>|null $offered
     */
    private static function offers(?array $offered, string $code): bool
    {
        return $offered === null || \in_array($code, $offered, true);
    }

    private static function bound(?int $bound): ?string
    {
        return $bound === null ? null : (string) $bound;
    }
}
