<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Application\Website\CatalogFilter;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * Narrows a product list to what fits the one a visitor has.
 *
 * @internal
 */
final readonly class FitFilters
{
    /**
     * Sent when a visitor wants to see everything again, so the page does not go back to the one it remembers.
     */
    public const string ALL = 'all';

    public function __construct(
        private FitProperties $fits,
        private Finder $finder,
    ) {
    }

    /**
     * @param array<array-key, mixed> $sent    by the code of the property
     * @param list<string>|null       $offered the filters the page offers, null for every one
     *
     * @return array<string, Subject> by the code of the property
     */
    public function chosen(array $sent, ?array $offered, string $locale): array
    {
        $chosen = [];
        foreach (array_intersect_key($this->fits->all($offered), $sent) as $code => $attribute) {
            $subject = \is_string($sent[$code]) ? $this->finder->subject($attribute, $sent[$code], $locale) : null;
            if ($subject !== null) {
                $chosen[$code] = $subject;
            }
        }

        return $chosen;
    }

    /**
     * One per property that something found has, or that is chosen.
     *
     * @param \Closure(Attribute): bool $isHeld whether a product found can have the property
     * @param list<string>|null         $offered
     *
     * @return list<CatalogFilter>
     */
    public function block(CatalogQuery $query, CatalogResult $result, \Closure $isHeld, ?array $offered): array
    {
        $filters = [];
        foreach ($this->fits->all($offered) as $code => $attribute) {
            $chosen = $query->filters->fits[$code] ?? null;
            if ($chosen === null && ! $isHeld($attribute)) {
                continue;
            }
            $filters[] = new CatalogFilter($code, $this->finder->asks($attribute, $query->locale), CatalogFilter::FIT, $chosen === null ? [] : [
                $chosen->id => [
                    'label' => $chosen->name,
                    'count' => $result->total,
                    'selected' => true,
                ],
            ]);
        }

        return $filters;
    }
}
