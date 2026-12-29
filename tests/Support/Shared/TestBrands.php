<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;

final class TestBrands
{
    /**
     * @param array<string, string> $colors
     */
    public static function resolver(array $colors = [], ?string $logoPath = null): BrandResolver
    {
        return new BrandResolver(self::configured($colors, $logoPath), new InMemoryHouseStyleRepository());
    }

    /**
     * @param array<string, string> $colors
     */
    public static function configured(array $colors = [], ?string $logoPath = null): ConfiguredBrand
    {
        return new ConfiguredBrand([
            'colors' => $colors,
            'fonts' => [],
            'typography' => [
                'body' => null,
                'heading' => null,
            ],
            'radii' => [],
            'logo' => [
                'path' => $logoPath,
                'alt' => '',
            ],
        ]);
    }
}
