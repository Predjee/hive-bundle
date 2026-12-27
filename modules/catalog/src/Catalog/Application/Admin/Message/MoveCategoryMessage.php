<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * Moves a category with its subtree under another parent, or to the top without one. The handler returns it.
 *
 * @internal
 */
final readonly class MoveCategoryMessage
{
    public function __construct(
        public string $id,
        public ?string $parentId,
        public string $locale,
    ) {
    }
}
