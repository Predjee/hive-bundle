<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * @internal
 */
final readonly class RemoveAttributeGroupMessage
{
    public function __construct(
        public string $id,
    ) {
    }
}
