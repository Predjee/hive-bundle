<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Brand;

use Yiggle\Hive\Shared\Domain\Brand\Brand;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;

/**
 * The form stylesheet's custom properties for one brand, only those that differ from its defaults, so a form without a
 * brand renders exactly as the stylesheet does. Served as a file of its own, as a strict Content Security Policy
 * blocks style attributes. Every value comes from a value object that checked it, so none can break out of the rule.
 *
 * @internal
 */
final class BrandStylesheet
{
    private const string SCOPE = '.hive-shell[data-hive-brand="%s"]';

    private const string SCOPE_ID = '/^[A-Za-z0-9_-]{1,64}$/D';

    /**
     * The form has no small corners of its own: inputs and buttons share the medium radius.
     */
    private const array RADII = [BrandRadius::Medium, BrandRadius::Large];

    private function __construct()
    {
    }

    /**
     * The rule applies to the root element whose `data-hive-brand` is the scope, so a page that a cache still holds
     * takes the brand as it is now.
     *
     * @return array{version: string, css: string}|null null when the brand changes nothing
     */
    public static function of(Brand $brand, string $scope): ?array
    {
        preg_match(self::SCOPE_ID, $scope) === 1 || throw new \InvalidArgumentException(\sprintf('"%s" cannot scope a brand stylesheet.', $scope));

        $properties = [...self::colors($brand), ...self::radii($brand), ...self::fonts($brand)];
        if ($properties === []) {
            return null;
        }

        $declarations = implode('', array_map(
            static fn (string $property, string $value): string => \sprintf("    %s: %s;\n", $property, $value),
            array_keys($properties),
            $properties,
        ));
        $faces = self::fontFaces($brand);
        $version = substr(hash('sha256', $faces . $declarations), 0, 16);

        return [
            'version' => $version,
            'css' => $faces . \sprintf(self::SCOPE, $scope) . " {\n" . $declarations . "}\n",
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function colors(Brand $brand): array
    {
        $properties = [];
        foreach (BrandColorRole::cases() as $role) {
            $color = $brand->colors->get($role);
            if ($color->hex === BrandDefaults::COLORS[$role->value]) {
                continue;
            }
            $properties[$role->cssProperty()] = $color->hex;
            if ($role === BrandColorRole::Primary) {
                $properties['--hive-primary-dark'] = self::darker($color);
                $properties['--hive-primary-soft'] = self::transparent($color, 0.12);
            }
            if ($role === BrandColorRole::Danger) {
                $properties['--hive-danger-bg'] = self::transparent($color, 0.08);
                $properties['--hive-danger-border'] = self::transparent($color, 0.25);
            }
        }

        return $properties;
    }

    /**
     * @return array<string, string>
     */
    private static function radii(Brand $brand): array
    {
        $properties = [];
        foreach (self::RADII as $radius) {
            $pixels = $brand->radii->get($radius);
            if ($pixels === BrandDefaults::RADII[$radius->value]) {
                continue;
            }
            $properties[$radius->cssProperty()] = $pixels . 'px';
            if ($radius === BrandRadius::Large) {
                $properties['--hive-radius-xl'] = (int) round($pixels * 1.5) . 'px';
            }
        }

        return $properties;
    }

    /**
     * The built-in system font is the stylesheet's own, so only another font is written.
     *
     * @return array<string, string>
     */
    private static function fonts(Brand $brand): array
    {
        $properties = [];
        foreach ([
            '--hive-font-body' => $brand->typography->body,
            '--hive-font-heading' => $brand->typography->heading,
        ] as $property => $font) {
            if ($font->name !== BrandFont::SYSTEM) {
                $properties[$property] = $font->stack();
            }
        }

        return $properties;
    }

    private static function fontFaces(Brand $brand): string
    {
        $fonts = [];
        foreach ([$brand->typography->body, $brand->typography->heading] as $font) {
            $fonts[$font->name] = $font;
        }

        return implode('', array_map(self::faces(...), $fonts));
    }

    private static function faces(BrandFont $font): string
    {
        $faces = '';
        foreach (array_filter([
            400 => $font->regularFile,
            700 => $font->boldFile,
        ]) as $weight => $file) {
            $faces .= \sprintf(
                "@font-face {\n    font-family: \"%s\";\n    src: url(\"%s\") format(\"%s\");\n    font-weight: %d;\n    font-display: swap;\n}\n",
                $font->family,
                $file,
                str_ends_with($file, '.woff2') ? 'woff2' : 'truetype',
                $weight,
            );
        }

        return $faces;
    }

    /**
     * Twelve percent towards black, for the primary button's hover.
     */
    private static function darker(BrandColor $color): string
    {
        return '#' . implode('', array_map(
            static fn (int $channel): string => str_pad(dechex((int) round($channel * 0.88)), 2, '0', \STR_PAD_LEFT),
            self::channels($color),
        ));
    }

    private static function transparent(BrandColor $color, float $alpha): string
    {
        return \sprintf('rgba(%s, %s)', implode(', ', self::channels($color)), rtrim(rtrim(number_format($alpha, 2, '.', ''), '0'), '.'));
    }

    /**
     * @return list<int>
     */
    private static function channels(BrandColor $color): array
    {
        return array_map(static fn (string $pair): int => (int) hexdec($pair), str_split(substr($color->hex, 1), 2));
    }
}
