<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * Part of a brand: what one source sets. Everything left out keeps the value of the sources before it.
 *
 * @api
 */
final readonly class BrandOverrides
{
    /**
     * @param array<string, BrandColor> $colors by BrandColorRole value
     * @param array<string, int> $radii by BrandRadius value
     * @param array<string, string> $tokens other properties of the stylesheet, such as `offer-radius`; mails and invoices have none
     */
    public function __construct(
        public array $colors = [],
        public ?BrandFont $bodyFont = null,
        public ?BrandFont $headingFont = null,
        public array $radii = [],
        public ?BrandLogo $logo = null,
        public array $tokens = [],
    ) {
        BrandTokens::checked($tokens);
        foreach (array_keys($colors) as $role) {
            BrandColorRole::tryFrom($role) !== null || throw new InvalidBrand(\sprintf('"%s" is not a brand colour.', $role));
        }
        foreach (array_keys($radii) as $radius) {
            BrandRadius::tryFrom($radius) !== null || throw new InvalidBrand(\sprintf('"%s" is not a brand radius.', $radius));
        }
    }

    public static function none(): self
    {
        return new self();
    }

    /**
     * What a single form may set: the primary colour and the logo.
     */
    public function forOneForm(): self
    {
        return new self(
            array_intersect_key($this->colors, [
                BrandColorRole::Primary->value => true,
            ]),
            logo: $this->logo,
        );
    }
}
