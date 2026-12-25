<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryFiltersInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategorySeoInput;

/**
 * The handler returns the new category.
 *
 * @internal
 */
final readonly class CreateCategoryMessage
{
    public function __construct(
        public CategoryInput $input,
        public string $locale,
        public ?string $parentId = null,
        public CategoryFiltersInput $filters = new CategoryFiltersInput(),
        public CategorySeoInput $seo = new CategorySeoInput(),
    ) {
    }
}
