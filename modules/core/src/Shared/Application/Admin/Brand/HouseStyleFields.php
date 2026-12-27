<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Brand;

use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

/**
 * The fields of the *House style* screen. An empty field sets nothing, so the value beneath it shows through; the
 * request is never trusted, so every value is checked again here.
 *
 * @internal
 */
final readonly class HouseStyleFields
{
    public const string BODY_FONT = 'bodyFont';

    public const string HEADING_FONT = 'headingFont';

    public const string LOGO = 'logo';

    public function __construct(
        private ConfiguredBrand $configured,
    ) {
    }

    public static function colorField(BrandColorRole $role): string
    {
        return lcfirst(str_replace('_', '', ucwords($role->value, '_'))) . 'Color';
    }

    public static function radiusField(BrandRadius $radius): string
    {
        return $radius->value . 'Radius';
    }

    /**
     * @return array<string, string|int|array{id: int}|null>
     */
    public function read(?HouseStyle $houseStyle): array
    {
        $overrides = $houseStyle?->overrides($this->configured->fonts()) ?? BrandOverrides::none();
        $values = [];
        foreach (BrandColorRole::cases() as $role) {
            $values[self::colorField($role)] = ($overrides->colors[$role->value] ?? null)?->hex;
        }
        foreach (BrandRadius::cases() as $radius) {
            $values[self::radiusField($radius)] = $overrides->radii[$radius->value] ?? null;
        }

        return [
            ...$values,
            self::BODY_FONT => $overrides->bodyFont?->name,
            self::HEADING_FONT => $overrides->headingFont?->name,
            self::LOGO => $overrides->logo?->mediaId === null ? null : [
                'id' => $overrides->logo->mediaId,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @throws InvalidHouseStyle
     */
    public function overrides(array $payload): BrandOverrides
    {
        $radii = [];
        foreach (BrandRadius::cases() as $radius) {
            $pixels = self::pixels($payload, self::radiusField($radius));
            if ($pixels !== null) {
                $radii[$radius->value] = $pixels;
            }
        }
        $logo = $payload[self::LOGO]['id'] ?? null;

        return new BrandOverrides(
            self::colors($payload),
            $this->font($payload, self::BODY_FONT),
            $this->font($payload, self::HEADING_FONT),
            $radii,
            \is_int($logo) && $logo > 0 ? BrandLogo::fromMedia($logo) : null,
        );
    }

    /**
     * Text in the primary colour is links in the form and the mails and the invoice accent, so it must read on white.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, BrandColor>
     */
    private static function colors(array $payload): array
    {
        $colors = [];
        foreach (BrandColorRole::cases() as $role) {
            $color = self::color($payload, self::colorField($role));
            if ($color === null) {
                continue;
            }
            if ($role === BrandColorRole::PrimaryText && ! $color->readsOnWhite()) {
                throw InvalidHouseStyle::at(self::colorField($role), 'unreadable');
            }
            $colors[$role->value] = $color;
        }

        return $colors;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function color(array $payload, string $field): ?BrandColor
    {
        $value = $payload[$field] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (! \is_string($value)) {
            throw InvalidHouseStyle::at($field, 'color');
        }
        try {
            return BrandColor::fromHex($value);
        } catch (InvalidBrand) {
            throw InvalidHouseStyle::at($field, 'color');
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function pixels(array $payload, string $field): ?int
    {
        $value = $payload[$field] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (! \is_int($value) || $value < 0 || $value > BrandRadius::MAX_PIXELS) {
            throw InvalidHouseStyle::at($field, 'radius');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function font(array $payload, string $field): ?BrandFont
    {
        $name = $payload[$field] ?? null;
        if ($name === null || $name === '') {
            return null;
        }

        $font = \is_string($name) ? $this->configured->fonts()[$name] ?? null : null;

        return $font ?? throw InvalidHouseStyle::at($field, 'font');
    }
}
