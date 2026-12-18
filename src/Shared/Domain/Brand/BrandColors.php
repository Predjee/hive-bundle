<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * A colour for every role.
 *
 * @api
 */
final readonly class BrandColors
{
    /**
     * @param array<string, BrandColor> $colors by role value, every role present
     */
    private function __construct(
        private array $colors,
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

    public function get(BrandColorRole $role): BrandColor
    {
        return $this->colors[$role->value];
    }

    /**
     * @param array<string, BrandColor> $overrides by role value
     */
    public function with(array $overrides): self
    {
        return self::of([...$this->colors, ...$overrides]);
    }
}
