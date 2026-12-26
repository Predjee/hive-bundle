<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogNumberInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Application\Search\CatalogSort;
use Yiggle\Hive\Catalog\Application\Search\SearchNumbers;

/**
 * The filters and orders of the numbers other slices add, such as a price. Visitors enter and read them with their
 * decimals; the index holds whole numbers.
 *
 * @internal
 */
final readonly class AddedNumberFilters
{
    private const string DESCENDING = '-';

    public function __construct(
        private SearchNumbers $numbers,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<array-key, mixed> $ranges  as the visitor sent them
     * @param list<string>|null       $offered null for every filter
     *
     * @return array<string, array{min: ?int, max: ?int}>
     */
    public function bounds(array $ranges, ?array $offered): array
    {
        $bounds = [];
        foreach ($this->offered($offered) as $key => $number) {
            $range = \is_array($ranges[$key] ?? null) ? $ranges[$key] : [];
            $bounds[$key] = [
                'min' => self::stored($number, $range['min'] ?? null),
                'max' => self::stored($number, $range['max'] ?? null),
            ];
        }

        return $bounds;
    }

    /**
     * What the visitor chose: the name, or a number by its key, with a dash before it for the highest first. Null when nothing.
     */
    public function sort(string $wanted): ?CatalogSort
    {
        $key = ltrim($wanted, self::DESCENDING);

        return $wanted === CatalogSort::NAME || isset($this->numbers->added()[$key]) ? new CatalogSort($key, str_starts_with($wanted, self::DESCENDING)) : null;
    }

    /**
     * The order first, then a range per number that some product found has.
     *
     * @param list<string>|null $offered
     *
     * @return list<CatalogFilter>
     */
    public function block(CatalogQuery $query, CatalogResult $result, ?array $offered): array
    {
        $filters = [];
        foreach ($this->offered($offered) as $key => $number) {
            $span = $result->spans[$key] ?? null;
            // When all cost the same there is nothing to choose; what is chosen stays, so it can be undone.
            if (isset($query->filters->ranges[$key]) || ($span !== null && $span['min'] < $span['max'])) {
                $filters[] = new CatalogFilter($key, $number->label($query->locale), CatalogFilter::RANGE, range: self::range($number, $query->filters->ranges[$key] ?? null, $span));
            }
        }

        return [...$this->orders($query, $result), ...$filters];
    }

    /**
     * Its ends are whole units around what is found, so a slider reaches both.
     *
     * @param array{min: ?int, max: ?int}|null $chosen
     * @param array{min: int, max: int}|null   $span
     */
    private static function range(CatalogNumberInterface $number, ?array $chosen, ?array $span): CatalogRange
    {
        $unit = 10 ** $number->decimals();

        return new CatalogRange(
            self::entered($number, $chosen['min'] ?? null),
            self::entered($number, $chosen['max'] ?? null),
            $span === null ? null : (string) (int) floor($span['min'] / $unit),
            $span === null ? null : (string) (int) ceil($span['max'] / $unit),
            $number->display()->value,
            $number->decimals() === 0 ? '1' : number_format(1 / $unit, $number->decimals(), '.', ''),
        );
    }

    /**
     * @return list<CatalogFilter>
     */
    private function orders(CatalogQuery $query, CatalogResult $result): array
    {
        $labels = $query->text === null ? [] : [
            CatalogSort::BEST_MATCH => $this->trans('yiggle_hive.catalog.sort_best', $query->locale),
        ];
        $labels += [
            CatalogSort::NAME => $this->trans('yiggle_hive.catalog.sort_name', $query->locale),
        ];
        foreach ($this->numbers->added() as $key => $number) {
            $parameters = [
                '{label}' => $number->label($query->locale),
            ];
            $labels[$key] = $this->trans('yiggle_hive.catalog.sort_low', $query->locale, $parameters);
            $labels[self::DESCENDING . $key] = $this->trans('yiggle_hive.catalog.sort_high', $query->locale, $parameters);
        }
        if (\count($labels) === 1) {
            return [];
        }
        $current = ($query->sort->descending ? self::DESCENDING : '') . $query->sort->by;
        $orders = [];
        foreach ($labels as $order => $label) {
            $orders[$order] = [
                'label' => $label,
                'count' => $result->total,
                'selected' => $order === $current,
            ];
        }

        return [new CatalogFilter(CatalogFilter::SORT, $this->trans('yiggle_hive.catalog.sort', $query->locale), CatalogFilter::SORT, $orders)];
    }

    /**
     * @param list<string>|null $offered
     *
     * @return array<string, CatalogNumberInterface>
     */
    private function offered(?array $offered): array
    {
        return $offered === null ? $this->numbers->added() : array_intersect_key($this->numbers->added(), array_flip($offered));
    }

    private static function stored(CatalogNumberInterface $number, mixed $entered): ?int
    {
        return is_numeric($entered) && abs((float) $entered) < \PHP_INT_MAX / 10 ** ($number->decimals() + 1) ? (int) round((float) $entered * 10 ** $number->decimals()) : null;
    }

    private static function entered(CatalogNumberInterface $number, ?int $stored): ?string
    {
        if ($stored === null) {
            return null;
        }
        $unit = 10 ** $number->decimals();

        return $stored % $unit === 0 ? (string) intdiv($stored, $unit) : number_format($stored / $unit, $number->decimals(), '.', '');
    }

    /**
     * @param array<string, string> $parameters
     */
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans($key, $parameters, 'yiggle_hive', $locale);
    }
}
