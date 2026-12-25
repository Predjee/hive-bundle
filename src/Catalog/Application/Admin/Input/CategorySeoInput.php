<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

/**
 * What search engines read of a category in the locale being edited. The page sends every field and Sulu leaves an
 * emptied one out, so a missing text is empty.
 *
 * @internal
 */
final readonly class CategorySeoInput
{
    public function __construct(
        public ?string $seoTitle = null,
        public ?string $seoDescription = null,
        public bool $seoNoIndex = false,
        public bool $seoHideInSitemap = false,
    ) {
    }
}
