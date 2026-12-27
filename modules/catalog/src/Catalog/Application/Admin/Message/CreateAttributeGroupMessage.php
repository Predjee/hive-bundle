<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeGroupInput;

/**
 * The handler returns the new entity.
 *
 * @internal
 */
final readonly class CreateAttributeGroupMessage
{
    public function __construct(
        public AttributeGroupInput $input,
        public string $locale,
    ) {
    }
}
