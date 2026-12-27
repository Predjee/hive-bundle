<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * Whole pixels per radius, at most BrandRadius::MAX_PIXELS.
 *
 * @api
 */
final readonly class BrandRadii
{
    /**
     * @param array<string, int> $pixels by radius value, every radius present
     */
    private function __construct(
        private array $pixels,
    ) {
    }

    /**
     * @param array<string, int> $pixels by radius value
     */
    public static function of(array $pixels): self
    {
        foreach (BrandRadius::cases() as $radius) {
            $value = $pixels[$radius->value] ?? null;
            if (! \is_int($value) || $value < 0 || $value > BrandRadius::MAX_PIXELS) {
                throw new InvalidBrand(\sprintf('The "%s" radius must be a whole number of pixels from 0 to %d.', $radius->value, BrandRadius::MAX_PIXELS));
            }
        }

        return new self(array_intersect_key($pixels, array_flip(array_map(static fn (BrandRadius $radius): string => $radius->value, BrandRadius::cases()))));
    }

    public function get(BrandRadius $radius): int
    {
        return $this->pixels[$radius->value];
    }

    /**
     * @param array<string, int> $overrides by radius value
     */
    public function with(array $overrides): self
    {
        return self::of([...$this->pixels, ...$overrides]);
    }
}
