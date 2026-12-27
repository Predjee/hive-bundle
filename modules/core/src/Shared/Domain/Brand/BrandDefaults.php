<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * The brand without any source: the values of the form's own stylesheet, so a host that sets nothing sees no change.
 *
 * @internal
 */
final class BrandDefaults
{
    public const array COLORS = [
        'primary' => '#a3c644',
        'on_primary' => '#0f172a',
        'primary_text' => '#4d7c0f',
        'text' => '#0f172a',
        'muted' => '#64748b',
        'border' => '#e2e8f0',
        'surface' => '#ffffff',
        'background' => '#f8fafc',
        'danger' => '#be123c',
    ];

    public const array RADII = [
        'small' => 6,
        'medium' => 12,
        'large' => 16,
    ];

    private function __construct()
    {
    }

    public static function brand(): Brand
    {
        $system = BrandFont::builtIn()[BrandFont::SYSTEM];

        return new Brand(
            BrandColors::defaults(array_map(BrandColor::fromHex(...), self::COLORS)),
            new BrandTypography($system, $system),
            BrandRadii::of(self::RADII),
        );
    }
}
