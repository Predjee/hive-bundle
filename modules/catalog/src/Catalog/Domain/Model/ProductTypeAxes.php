<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * The axes of a product type: which of its properties its variants vary in, in which order.
 *
 * @internal
 */
final class ProductTypeAxes
{
    public const int MAX = 3;

    private function __construct()
    {
    }

    /**
     * @param list<ProductTypeAttribute> $links all of the type's properties
     * @param list<ProductTypeAttribute> $axes  those to vary in, in axis order
     *
     * @throws CatalogRuleViolation
     */
    public static function set(array $links, array $axes): void
    {
        if (\count($axes) > self::MAX) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.too_many_axes', [
                '{max}' => self::MAX,
            ]);
        }
        foreach ($links as $link) {
            $link->makeAxis(null);
        }
        foreach (array_values($axes) as $position => $link) {
            $link->makeAxis($position);
        }
    }

    /**
     * @param list<ProductTypeAttribute> $links
     *
     * @return list<ProductTypeAttribute> in axis order
     */
    public static function of(array $links): array
    {
        $axes = array_values(array_filter($links, static fn (ProductTypeAttribute $link): bool => $link->isAxis()));
        usort($axes, static fn (ProductTypeAttribute $a, ProductTypeAttribute $b): int => $a->getAxisPosition() <=> $b->getAxisPosition());

        return $axes;
    }
}
