<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryFiltersInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;

/**
 * The handler returns the changed category.
 *
 * @internal
 */
final readonly class ModifyCategoryMessage
{
    public function __construct(
        public string $id,
        public CategoryInput $input,
        public string $locale,
        public CategoryFiltersInput $filters = new CategoryFiltersInput(),
    ) {
    }
}
