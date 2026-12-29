<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * The house style the form, the mails and the invoices read. Built from BrandDefaults with the overrides of each
 * source laid over it.
 *
 * @api
 */
final readonly class Brand
{
    /**
     * @param array<string, string> $tokens other properties of the stylesheet, by name without `--hive-`
     */
    public function __construct(
        public BrandColors $colors,
        public BrandTypography $typography,
        public BrandRadii $radii,
        public ?BrandLogo $logo = null,
        public array $tokens = [],
    ) {
    }

    public function withOverrides(BrandOverrides $overrides): self
    {
        return new self(
            $this->colors->with($overrides->colors),
            $this->typography->with($overrides->bodyFont, $overrides->headingFont),
            $this->radii->with($overrides->radii),
            $overrides->logo ?? $this->logo,
            [...$this->tokens, ...$overrides->tokens],
        );
    }
}
