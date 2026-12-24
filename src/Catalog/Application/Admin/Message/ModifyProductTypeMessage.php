<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;

/**
 * The handler returns the changed entity.
 *
 * @internal
 */
final readonly class ModifyProductTypeMessage
{
    public function __construct(
        public string $id,
        public ProductTypeInput $input,
        public string $locale,
    ) {
    }
}
