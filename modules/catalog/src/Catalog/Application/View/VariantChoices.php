<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * A product's variants as a visitor chooses them, one property at a time. A value adds to what is chosen, keeping
 * the other values while some variant has them all; it leads to a variant once every property is chosen, and
 * nothing is chosen for the visitor.
 *
 * @internal
 */
final class VariantChoices
{
    private function __construct()
    {
    }

    /**
     * @param array<array-key, mixed> $chosen values chosen so far by property code, read when no variant is shown
     *
     * @return list<array{code: string, label: string, options: list<array{text: string, variantId: ?string, chosen: ?array<string, string>, selected: bool, available: bool}>}>
     */
    public static function of(ProductView $product, ?ProductView $current, array $chosen = []): array
    {
        $axes = $product->identity->axes;
        $variants = self::withAxisValues($product->shownVariants(), $axes);
        $selection = $current === null ? self::selection($chosen, $axes) : self::axisValues($current, $axes);

        // The properties variants differ in are the variants' own, so a variant names them.
        $namer = $variants[0][0] ?? $product;
        $choices = [];
        foreach ($axes as $code) {
            $choices[] = [
                'code' => $code,
                'label' => $namer->label($code),
                'options' => self::options($code, $variants, $selection, \count($axes)),
            ];
        }

        return $choices;
    }

    /**
     * @param list<array{ProductView, array<string, string>}> $variants
     * @param array<string, string>                           $selection
     *
     * @return list<array{text: string, variantId: ?string, chosen: ?array<string, string>, selected: bool, available: bool}>
     */
    private static function options(string $code, array $variants, array $selection, int $axisCount): array
    {
        $options = [];
        foreach ($variants as [, $values]) {
            $text = $values[$code];
            if ($text !== '' && ! isset($options[$text])) {
                $options[$text] = self::option($code, $text, $variants, $selection, $axisCount);
            }
        }

        return array_values($options);
    }

    /**
     * @param list<array{ProductView, array<string, string>}> $variants
     * @param array<string, string>                           $selection
     *
     * @return array{text: string, variantId: ?string, chosen: ?array<string, string>, selected: bool, available: bool}
     */
    private static function option(string $code, string $text, array $variants, array $selection, int $axisCount): array
    {
        $next = [
            ...$selection,
            $code => $text,
        ];
        $matching = self::matching($variants, $next);
        if ($matching === []) {
            $next = [
                $code => $text,
            ];
            $matching = self::matching($variants, $next);
        }
        $target = \count($next) === $axisCount ? ($matching[0] ?? null) : null;

        return [
            'text' => $text,
            'variantId' => $target?->identity->variantId,
            'chosen' => $target === null ? $next : null,
            'selected' => ($selection[$code] ?? null) === $text,
            'available' => array_any($matching, static fn (ProductView $variant): bool => $variant->isAvailable()),
        ];
    }

    /**
     * @param list<array{ProductView, array<string, string>}> $variants
     * @param array<string, string>                           $values
     *
     * @return list<ProductView> the variants that have all these values, in their order
     */
    private static function matching(array $variants, array $values): array
    {
        $found = [];
        foreach ($variants as [$variant, $own]) {
            if (\count(array_intersect_assoc($values, $own)) === \count($values)) {
                $found[] = $variant;
            }
        }

        return $found;
    }

    /**
     * What a visitor's address says is chosen, for the properties variants differ in only.
     *
     * @param array<array-key, mixed> $chosen
     * @param list<string>            $axes
     *
     * @return array<string, string>
     */
    private static function selection(array $chosen, array $axes): array
    {
        $selection = [];
        foreach ($axes as $code) {
            $value = $chosen[$code] ?? null;
            if (\is_string($value) && $value !== '') {
                $selection[$code] = $value;
            }
        }

        return $selection;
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
}
