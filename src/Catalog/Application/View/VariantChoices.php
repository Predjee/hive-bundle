<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * A product's variants as a visitor chooses them: per property they vary in, its values, each leading to the variant
 * that has it and keeps the other values of the variant shown now, else to the first that has it.
 *
 * @internal
 */
final class VariantChoices
{
    private const string SEPARATOR = "\u{1F}";

    private function __construct()
    {
    }

    /**
     * @return list<array{code: string, label: string, options: list<array{text: string, variantId: ?string, selected: bool, available: bool}>}>
     */
    public static function of(ProductView $product, ?ProductView $current): array
    {
        $axes = $product->identity->axes;
        $variants = self::withAxisValues($product->shownVariants(), $axes);
        $byCombination = self::byCombination($variants);
        $currentValues = $current === null ? null : self::axisValues($current, $axes);

        // The properties variants differ in are the variants' own, so a variant names them.
        $namer = $variants[0][0] ?? $product;
        $choices = [];
        foreach ($axes as $code) {
            $choices[] = [
                'code' => $code,
                'label' => $namer->label($code),
                'options' => self::options($code, $variants, $byCombination, $currentValues),
            ];
        }

        return $choices;
    }

    /**
     * @param list<array{ProductView, array<string, string>}> $variants
     * @param array<string, ProductView>                      $byCombination
     * @param array<string, string>|null                      $currentValues
     *
     * @return list<array{text: string, variantId: ?string, selected: bool, available: bool}>
     */
    private static function options(string $code, array $variants, array $byCombination, ?array $currentValues): array
    {
        $options = [];
        foreach ($variants as [$variant, $values]) {
            $text = $values[$code];
            if ($text === '' || isset($options[$text])) {
                continue;
            }
            $target = self::target($code, $text, $byCombination, $currentValues) ?? $variant;
            $options[$text] = [
                'text' => $text,
                'variantId' => $target->identity->variantId,
                'selected' => ($currentValues[$code] ?? null) === $text,
                'available' => $target->isAvailable(),
            ];
        }

        return array_values($options);
    }

    /**
     * The variant with this value and the other values of the variant shown now; null without one shown or without
     * such a variant.
     *
     * @param array<string, ProductView>      $byCombination
     * @param array<string, string>|null      $currentValues
     */
    private static function target(string $code, string $text, array $byCombination, ?array $currentValues): ?ProductView
    {
        if ($currentValues === null) {
            return null;
        }

        return $byCombination[self::key([
            ...$currentValues,
            $code => $text,
        ])] ?? null;
    }

    /**
     * Each variant with its axis values, read once.
     *
     * @param list<ProductView> $variants
     * @param list<string>      $axes
     *
     * @return list<array{ProductView, array<string, string>}>
     */
    private static function withAxisValues(array $variants, array $axes): array
    {
        return array_map(static fn (ProductView $variant): array => [$variant, self::axisValues($variant, $axes)], $variants);
    }

    /**
     * The first variant of each combination, as the first one wins where two would share it.
     *
     * @param list<array{ProductView, array<string, string>}> $variants
     *
     * @return array<string, ProductView>
     */
    private static function byCombination(array $variants): array
    {
        $byCombination = [];
        foreach ($variants as [$variant, $values]) {
            $byCombination[self::key($values)] ??= $variant;
        }

        return $byCombination;
    }

    /**
     * @param list<string> $axes
     *
     * @return array<string, string> by axis code, in axis order
     */
    private static function axisValues(ProductView $variant, array $axes): array
    {
        $values = [];
        foreach ($axes as $code) {
            $values[$code] = $variant->value($code)->text;
        }

        return $values;
    }

    /**
     * @param array<string, string> $values by axis code, in axis order
     */
    private static function key(array $values): string
    {
        return implode(self::SEPARATOR, $values);
    }
}
