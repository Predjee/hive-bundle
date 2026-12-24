<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\AxisKey;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Makes every missing combination of the chosen axis values as a variant, with an article number from a pattern;
 * combinations the product already has are skipped, so generating twice makes nothing new.
 *
 * @internal
 */
final readonly class VariantGenerator
{
    public const int MAX_VARIANTS = 500;

    public function __construct(
        private VariantSkuPattern $skus,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, list<string>> $chosen axis property code => choice codes (`1`/`0` for yes or no)
     *
     * @return list<Variant> the variants made
     *
     * @throws CatalogRuleViolation
     */
    public function generate(Product $product, array $chosen, string $pattern): array
    {
        $axes = $product->getProductType()->getAxes();
        if ($axes === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.no_variants');
        }
        $combinations = self::combinations(array_map(fn (ProductTypeAttribute $axis): array => $this->values($axis, $chosen), $axes));
        if (\count($combinations) > self::MAX_VARIANTS) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.too_many_variants', [
                '{max}' => self::MAX_VARIANTS,
            ]);
        }
        $existing = array_fill_keys(array_map(static fn (Variant $variant): string => $variant->getAxisKey(), $product->getVariants()), true);
        $choices = array_map(static fn (ProductTypeAttribute $axis): array => self::choicesById($axis->getAttribute()), $axes);
        $made = [];
        foreach ($combinations as $combination) {
            $stored = array_map(static fn (array $value): string => $value[0], $combination);
            if (isset($existing[AxisKey::of($product->getProductType(), $stored)])) {
                continue;
            }
            $variant = $product->addVariant($stored, $this->clock->now());
            $this->setAxisValues($product, $variant, $axes, $choices, $combination);
            $variant->identify($this->skus->sku($pattern, $product, array_map(static fn (array $value): string => $value[1], $combination)), null);
            $made[] = $variant;
        }
        $product->settleSkus();

        return $made;
    }

    /**
     * @param list<ProductTypeAttribute>                $axes
     * @param list<array<string, AttributeOption>>      $choices     per axis, by id; none for a yes or no axis
     * @param list<array{string, string}>               $combination stored value and code per axis
     */
    private function setAxisValues(Product $product, Variant $variant, array $axes, array $choices, array $combination): void
    {
        foreach ($axes as $position => $axis) {
            $attribute = $axis->getAttribute();
            $option = $choices[$position][$combination[$position][0]] ?? null;
            $value = $option === null ? StoredValue::boolean($combination[$position][0] === '1') : StoredValue::option($option->getId());
            $product->setValue($variant, $attribute, ValueKey::ALL_LOCALES, AttributeValue::of($value), [ValuePart::single($option === null ? StorageKind::Boolean : StorageKind::Option)], static fn (): AttributeOption => $option ?? throw new \LogicException('No choice.'));
        }
    }

    /**
     * @return array<string, AttributeOption>
     */
    private static function choicesById(Attribute $attribute): array
    {
        $byId = [];
        foreach ($attribute->getChoices() as $choice) {
            $byId[$choice->getId()] = $choice;
        }

        return $byId;
    }

    /**
     * @param array<string, list<string>> $chosen
     *
     * @return list<array{string, string}> stored value and code, of the chosen values of the axis
     */
    private function values(ProductTypeAttribute $axis, array $chosen): array
    {
        $codes = $chosen[$axis->getAttribute()->getCode()->value] ?? [];
        $choices = $axis->getAttribute()->getChoices();
        $values = $choices === []
            ? array_map(static fn (string $code): array => [$code === '1' ? '1' : '0', $code === '1' ? 'yes' : 'no'], array_values(array_intersect($codes, ['1', '0'])))
            : array_map(static fn (AttributeOption $choice): array => [$choice->getId(), $choice->getCode()], array_values(array_filter($choices, static fn (AttributeOption $choice): bool => \in_array($choice->getCode(), $codes, true))));
        if ($values === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.axis_value_required');
        }

        return $values;
    }

    /**
     * @param list<list<array{string, string}>> $lists
     *
     * @return list<list<array{string, string}>>
     */
    private static function combinations(array $lists): array
    {
        $combinations = [[]];
        foreach ($lists as $values) {
            $next = [];
            foreach ($combinations as $combination) {
                foreach ($values as $value) {
                    $next[] = [...$combination, $value];
                }
            }
            $combinations = $next;
        }

        return $combinations;
    }
}
