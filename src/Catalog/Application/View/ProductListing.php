<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Domain\Model\SearchAppearance;

/**
 * How a product is offered in one language: whether it can be ordered (its stock is not counted or something is left;
 * a product with variants while one of them can), how search engines see it, and its own URL part if it has one.
 *
 * @api
 */
final readonly class ProductListing
{
    public SearchAppearance $search;

    public function __construct(
        public bool $available = true,
        ?SearchAppearance $search = null,
        public ?string $slug = null,
    ) {
        $this->search = $search ?? SearchAppearance::none();
    }
}
