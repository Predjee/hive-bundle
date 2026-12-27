<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

/**
 * How the site looks, as far as somebody said: what is left out keeps following the bundle or the main colour.
 *
 * @internal
 */
final readonly class HouseStyleAnswers
{
    public const string COLOR = 'color';

    public const string CORNERS = 'corners';

    public const string FONT = 'font';

    public const string LOGO = 'logo';

    public const array CORNER_PIXELS = [
        'square' => [
            'small' => 0,
            'medium' => 0,
            'large' => 0,
        ],
        'soft' => [],
        'round' => [
            'small' => 10,
            'medium' => 20,
            'large' => 24,
        ],
    ];

    /**
     * @param SiteFont|string|null $font one of the site, or the name of one the bundle brings
     *
     * @throws InvalidBrand
     */
    public function __construct(
        private ?string $color = null,
        private ?string $corners = null,
        private SiteFont|string|null $font = null,
        private ?string $logo = null,
    ) {
        $color === null || BrandColor::fromHex($color);
        if ($corners !== null && ! isset(self::CORNER_PIXELS[$corners])) {
            throw new InvalidBrand(\sprintf('--corners takes %s, not "%s".', implode(', ', array_keys(self::CORNER_PIXELS)), $corners));
        }
        if (\is_string($font) && ! isset(BrandFont::builtIn()[$font])) {
            throw new InvalidBrand(\sprintf('--font takes %s, or a font in public/fonts, not "%s".', implode(', ', array_keys(BrandFont::builtIn())), $font));
        }
    }

    /**
     * @return array<string, mixed> under `yiggle_hive`
     */
    public function configuration(): array
    {
        $font = $this->font instanceof SiteFont ? $this->font->name : $this->font;
        $brand = array_filter([
            'colors' => $this->color === null ? [] : [
                'primary' => $this->color,
            ],
            'fonts' => $this->font instanceof SiteFont ? [
                $this->font->name => $this->font->configuration(),
            ] : [],
            'typography' => $font === null ? [] : [
                'body' => $font,
                'heading' => $font,
            ],
            'radii' => $this->corners === null ? [] : self::CORNER_PIXELS[$this->corners],
            'logo' => $this->logo === null ? [] : [
                'path' => $this->logo,
            ],
        ], static fn (array $part): bool => $part !== []);

        return $brand === [] ? [] : [
            'brand' => $brand,
        ];
    }

    /**
     * @return list<string>
     */
    public function options(): array
    {
        $options = [];
        foreach ([
            self::COLOR => $this->color,
            self::CORNERS => $this->corners,
            self::FONT => $this->font instanceof SiteFont ? $this->font->name : $this->font,
            self::LOGO => $this->logo,
        ] as $name => $value) {
            if ($value !== null) {
                $options[] = '--' . $name . '=' . $value;
            }
        }

        return $options;
    }
}
