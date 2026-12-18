<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * What an editor set for the whole site, one row. Everything left empty keeps the value of the configuration and the
 * providers; a font the host no longer offers is left out instead of breaking every page.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_brand')]
final class HouseStyle
{
    public const string ID = 'house_style';

    #[ORM\Id]
    #[ORM\Column(length: 20)]
    private string $id = self::ID;

    /**
     * @var array<string, string> hex by role value
     */
    #[ORM\Column(type: Types::JSON)]
    private array $colors = [];

    #[ORM\Column(name: 'body_font', length: 40, nullable: true)]
    private ?string $bodyFont = null;

    #[ORM\Column(name: 'heading_font', length: 40, nullable: true)]
    private ?string $headingFont = null;

    /**
     * @var array<string, int> pixels by radius value
     */
    #[ORM\Column(type: Types::JSON)]
    private array $radii = [];

    #[ORM\Column(name: 'logo_media_id', nullable: true)]
    private ?int $logoMediaId = null;

    /**
     * Only a logo from the media library: a path belongs in the configuration.
     */
    public function restyle(BrandOverrides $overrides): void
    {
        $logo = $overrides->logo;
        if ($logo !== null && $logo->mediaId === null) {
            throw new InvalidBrand('The house style takes its logo from the media library.');
        }
        foreach ($overrides->radii as $radius => $pixels) {
            ($pixels >= 0 && $pixels <= BrandRadius::MAX_PIXELS)
                || throw new InvalidBrand(\sprintf('The %s radius must be 0 to %d pixels.', $radius, BrandRadius::MAX_PIXELS));
        }

        $this->colors = array_map(static fn (BrandColor $color): string => $color->hex, $overrides->colors);
        $this->bodyFont = $overrides->bodyFont?->name;
        $this->headingFont = $overrides->headingFont?->name;
        $this->radii = $overrides->radii;
        $this->logoMediaId = $logo?->mediaId;
    }

    /**
     * @param array<string, BrandFont> $fonts the fonts on offer, by name
     */
    public function overrides(array $fonts): BrandOverrides
    {
        return new BrandOverrides(
            array_map(BrandColor::fromHex(...), array_intersect_key($this->colors, self::roles())),
            $this->bodyFont === null ? null : $fonts[$this->bodyFont] ?? null,
            $this->headingFont === null ? null : $fonts[$this->headingFont] ?? null,
            array_intersect_key($this->radii, array_flip(array_map(static fn (BrandRadius $radius): string => $radius->value, BrandRadius::cases()))),
            $this->logoMediaId === null ? null : BrandLogo::fromMedia($this->logoMediaId),
        );
    }

    /**
     * @return array<string, true>
     */
    private static function roles(): array
    {
        return array_fill_keys(array_map(static fn (BrandColorRole $role): string => $role->value, BrandColorRole::cases()), true);
    }
}
