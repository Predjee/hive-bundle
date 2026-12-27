<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\Message;

/**
 * @internal
 */
final readonly class RemovePlaceMessage
{
    public function __construct(
        public string $id,
    ) {
    }
}
