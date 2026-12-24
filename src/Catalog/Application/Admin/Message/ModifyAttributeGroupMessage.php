<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeGroupInput;

/**
 * The handler returns the changed entity.
 *
 * @internal
 */
final readonly class ModifyAttributeGroupMessage
{
    public function __construct(
        public string $id,
        public AttributeGroupInput $input,
        public string $locale,
    ) {
    }
}
