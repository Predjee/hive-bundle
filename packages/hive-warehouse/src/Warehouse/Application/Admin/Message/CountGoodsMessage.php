<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\Message;

/**
 * @internal
 */
final readonly class CountGoodsMessage
{
    public function __construct(
        public string $place,
        public string $itemId,
        public int $units,
    ) {
    }
}
