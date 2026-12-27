<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

/**
 * The slices that are installed, each after what it needs.
 *
 * @internal
 */
final class Slices
{
    private const array KNOWN = [CoreSlice::class, FormsSlice::class, CommerceSlice::class, CatalogSlice::class, ShopSlice::class, PickingSlice::class, CrmSlice::class, AccountSlice::class];

    private function __construct()
    {
    }

    /**
     * @return array<string, Slice> by key
     */
    public static function installed(): array
    {
        $slices = [];
        foreach (array_filter(self::KNOWN, class_exists(...)) as $slice) {
            $slices[$slice::key()] = new $slice();
        }

        return $slices;
    }

    /**
     * @param array<string, mixed> $config all of `yiggle_hive`
     *
     * @return array<string, Slice> by key
     */
    public static function on(array $config): array
    {
        return array_filter(self::installed(), static fn (Slice $slice): bool => $slice->isOn($config));
    }

    /**
     * Says so when a slice is on while one it needs is not.
     *
     * @param array<string, mixed> $config all of `yiggle_hive`
     *
     * @return array<string, mixed>
     */
    public static function checked(array $config): array
    {
        $on = self::on($config);
        foreach ($on as $key => $slice) {
            $missing = array_values(array_filter($slice->needs(), static fn (string $needed): bool => ! isset($on[$needed])));
            if ($missing !== []) {
                throw new \InvalidArgumentException(\sprintf('"%1$s.enabled" is true, but %1$s builds on %2$s. Set "%3$s.enabled" to true as well.', $key, implode(' and ', $missing), implode('.enabled" and "', $missing)));
            }
        }

        return $config;
    }
}
