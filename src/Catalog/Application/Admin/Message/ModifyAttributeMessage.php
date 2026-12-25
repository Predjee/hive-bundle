<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeBehaviourInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeFilteringInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeInput;

/**
 * The handler returns the changed entity.
 *
 * @internal
 */
final readonly class ModifyAttributeMessage
{
    public function __construct(
        public string $id,
        public AttributeInput $input,
        public AttributeBehaviourInput $behaviour,
        public string $locale,
        public AttributeFilteringInput $filtering = new AttributeFilteringInput(),
    ) {
    }
}
