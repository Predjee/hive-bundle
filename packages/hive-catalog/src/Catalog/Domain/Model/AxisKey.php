<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * A variant's axis values as one text, `colour=red;size=l`, so the database refuses a second variant with the same
 * combination.
 *
 * @internal
 */
final class AxisKey
{
    private function __construct()
    {
    }

    /**
     * @param list<string> $values the value per axis of the type, in axis order: an option id or `1`/`0`
     *
     * @throws CatalogRuleViolation
     */
    public static function of(ProductType $productType, array $values): string
    {
        $axes = $productType->getAxes();
        if (\count($values) !== \count($axes) || \in_array('', $values, true)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.axis_value_required');
        }
        $parts = [];
        foreach ($axes as $position => $axis) {
            $parts[] = $axis->getAttribute()->getCode()->value . '=' . $values[$position];
        }

        return implode(';', $parts);
    }

    /**
     * @param list<string>  $values
     * @param array<Variant> $others the product's other variants
     *
     * @throws CatalogRuleViolation
     */
    public static function free(ProductType $productType, array $values, array $others): string
    {
        $key = self::of($productType, $values);
        foreach ($others as $variant) {
            if ($variant->getAxisKey() === $key) {
                throw CatalogRuleViolation::because('yiggle_hive.catalog.error.variant_exists');
            }
        }

        return $key;
    }

    /**
     * @return array<string, string> axis property code => value
     */
    public static function values(string $key): array
    {
        $values = [];
        foreach (explode(';', $key) as $pair) {
            [$code, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $values[$code] = $value;
        }

        return $values;
    }
}
