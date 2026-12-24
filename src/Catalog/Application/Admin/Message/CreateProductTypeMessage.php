<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;

/**
 * The handler returns the new entity.
 *
 * @internal
 */
final readonly class CreateProductTypeMessage
{
    public function __construct(
        public ProductTypeInput $input,
        public string $locale,
    ) {
    }
}
