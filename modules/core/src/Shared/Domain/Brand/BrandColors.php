<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * A colour for every role. A role no source set follows a primary that differs from the default, so a host that
 * sets only its primary never shows the bundle's own palette next to it.
 *
 * @api
 */
final readonly class BrandColors
{
    private const float DARKEN_STEP = 0.05;

    /**
     * @param array<string, BrandColor> $colors by role value, every role present
     * @param array<string, true> $unset role values no source set
     */
    private function __construct(
        private array $colors,
        private array $unset = [],
        private ?BrandColor $defaultPrimary = null,
    ) {
    }

    /**
     * @param array<string, BrandColor> $colors by role value
     */
    public static function of(array $colors): self
    {
        foreach (BrandColorRole::cases() as $role) {
            isset($colors[$role->value]) || throw new InvalidBrand(\sprintf('The brand has no "%s" colour.', $role->value));
        }

        return new self(array_intersect_key($colors, array_flip(array_map(static fn (BrandColorRole $role): string => $role->value, BrandColorRole::cases()))));
    }

    /**
     * Colours no source set yet: the ones that follow the primary give way to it as soon as it is set.
     *
     * @param array<string, BrandColor> $colors by role value
     */
    public static function defaults(array $colors): self
    {
        $brand = self::of($colors);

        return new self($brand->colors, array_fill_keys(array_keys($brand->colors), true), $brand->colors[BrandColorRole::Primary->value]);
    }

    public function get(BrandColorRole $role): BrandColor
    {
        if (! $this->followsPrimary($role)) {
            return $this->colors[$role->value];
        }

        return $role === BrandColorRole::PrimaryText ? $this->readablePrimary() : $this->onPrimary();
    }

    /**
     * @param array<string, BrandColor> $overrides by role value
     */
    public function with(array $overrides): self
    {
        $colors = self::of([...$this->colors, ...$overrides]);

        return new self($colors->colors, array_diff_key($this->unset, $overrides), $this->defaultPrimary);
    }

    /**
     * Whether nobody set this colour, so that another primary changes it too.
     */
    public function isLeftToPrimary(BrandColorRole $role): bool
    {
        return \in_array($role, [BrandColorRole::PrimaryText, BrandColorRole::OnPrimary], true) && isset($this->unset[$role->value]);
    }

    private function followsPrimary(BrandColorRole $role): bool
    {
        return $this->isLeftToPrimary($role)
            && $this->defaultPrimary !== null
            && ! $this->defaultPrimary->equals($this->colors[BrandColorRole::Primary->value]);
    }

    /**
     * The primary as text on the cards and on white paper, darkened only as far as it takes to read.
     */
    private function readablePrimary(): BrandColor
    {
        $primary = $this->colors[BrandColorRole::Primary->value];
        $grounds = [$this->colors[BrandColorRole::Surface->value], BrandColor::fromHex('#ffffff')];
        $black = BrandColor::fromHex('#000000');
        for ($share = 0.0; $share < 1.0; $share += self::DARKEN_STEP) {
            $color = $primary->mixedWith($black, $share);
            if (min(array_map($color->contrastAgainst(...), $grounds)) >= BrandColor::READABLE) {
                return $color;
            }
        }

        return $black;
    }

    private function onPrimary(): BrandColor
    {
        $primary = $this->colors[BrandColorRole::Primary->value];
        $white = BrandColor::fromHex('#ffffff');
        $text = $this->colors[BrandColorRole::Text->value];

        return $white->contrastAgainst($primary) >= $text->contrastAgainst($primary) ? $white : $text;
    }
}
