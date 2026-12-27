<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\Model\AxisKey;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Sku;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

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
    public function sku(string $pattern, Product $product, array $codes, ?string $base = null): Sku
    {
        $replace = [
            '{sku}' => $base ?? $product->getSku() ?? 'P' . substr($product->getId(), -6),
            '{axes}' => str_replace('_', '-', implode('-', $codes)),
        ];
        foreach ($product->getProductType()->getAxes() as $position => $axis) {
            $replace['{' . $axis->getAttribute()->getCode()->value . '}'] = $codes[$position] ?? '';
        }

        return Sku::of(strtoupper(strtr($pattern === '' ? self::DEFAULT : $pattern, $replace)));
    }

    /**
     * The codes of a variant's axis values, in axis order: a choice's code, `yes` or `no`.
     *
     * @return list<string>
     */
    public function axisCodes(Product $product, Variant $variant): array
    {
        $stored = AxisKey::values($variant->getAxisKey());
        $codes = [];
        foreach ($product->getProductType()->getAxes() as $position => $axis) {
            $value = (string) ($stored[$axis->getAttribute()->getCode()->value] ?? $stored[$position] ?? '');
            $choice = array_find($axis->getAttribute()->getChoices(), static fn ($one): bool => $one->getId() === $value);
            $codes[] = $choice?->getCode() ?? ($value === '1' ? 'yes' : 'no');
        }

        return $codes;
    }
}
