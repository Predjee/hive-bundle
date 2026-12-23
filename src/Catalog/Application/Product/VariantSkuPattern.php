<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Sku;

/**
 * An article number from a pattern: `{sku}` is the product's model number, `{axis code}` an axis value's code, in
 * capitals. The default joins them with dashes: `TS-RED-L`.
 *
 * @internal
 */
final class VariantSkuPattern
{
    public const string DEFAULT = '{sku}-{axes}';

    /**
     * @param list<string> $codes the axis values' codes, in axis order
     *
     * @throws CatalogRuleViolation
     */
    public function sku(string $pattern, Product $product, array $codes): Sku
    {
        $replace = [
            '{sku}' => $product->getSku() ?? 'P' . substr($product->getId(), -6),
            '{axes}' => implode('-', $codes),
        ];
        foreach ($product->getProductType()->getAxes() as $position => $axis) {
            $replace['{' . $axis->getAttribute()->getCode()->value . '}'] = $codes[$position] ?? '';
        }

        return Sku::of(strtoupper(strtr($pattern === '' ? self::DEFAULT : $pattern, $replace)));
    }
}
