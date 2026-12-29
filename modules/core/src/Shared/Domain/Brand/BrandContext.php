<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * What the brand is resolved for. `formBrand` is what the form's editor set; the resolver keeps only what a form may
 * set and skips it for invoices.
 *
 * @api
 */
final readonly class BrandContext
{
    /**
     * @param string|null $look the one of `yiggle_hive.brand.looks` that the form wears
     */
    public function __construct(
        public BrandChannel $channel,
        public ?string $webspace = null,
        public ?string $formUuid = null,
        public BrandOverrides $formBrand = new BrandOverrides(),
        public ?string $look = null,
    ) {
    }
}
