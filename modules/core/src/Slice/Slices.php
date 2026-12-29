<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * The slices that are installed, each after what it needs.
 *
 * @internal
 */
final class Slices
{
    private const array KNOWN = [CoreSlice::class, FormsSlice::class, CommerceSlice::class, CatalogSlice::class, ShopSlice::class, PickingSlice::class, TicketsSlice::class, WarehouseSlice::class, CrmSlice::class, AccountSlice::class];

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
     * @return list<string> the root of every module, the core first
     */
    public static function paths(): array
    {
        return array_values(array_unique(array_map(static fn (Slice $slice): string => $slice->path(), array_values(self::installed()))));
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
     * Before Symfony has read the configuration, so from what was written there.
     *
     * @param array<array<string, mixed>> $given   all of `yiggle_hive`, per file, the last one wins
     * @param array<string, mixed>       $defaults
     *
     * @return array<string, Slice> by key
     */
    public static function among(array $given, array $defaults, ParameterBagInterface $parameters): array
    {
        $config = $defaults;
        foreach ($given as $file) {
            foreach (array_keys(self::installed()) as $key) {
                if (\is_array($file[$key] ?? null) && \array_key_exists('enabled', $file[$key])) {
                    $config[$key] = [
                        'enabled' => $parameters->resolveValue($file[$key]['enabled']),
                    ];
                }
            }
        }

        return self::on($config);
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
