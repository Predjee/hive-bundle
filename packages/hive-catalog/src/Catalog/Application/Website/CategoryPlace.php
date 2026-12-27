<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * Where a category sits for a visitor: the category above it and those below it, named in the page's language.
 *
 * @api
 */
final readonly class CategoryPlace
{
    /**
     * @param array{id: string, name: string}|null $parent   null at the top or when the parent has no name in the language
     * @param array<string, string>                $children subcategory id => name
     */
    public function __construct(
        public ?array $parent = null,
        public array $children = [],
    ) {
    }
}
