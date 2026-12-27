<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\Message;

/**
 * @internal
 */
final readonly class MoveGoodsMessage
{
    public function __construct(
        public string $from,
        public string $to,
        public string $itemId,
        public int $units,
    ) {
    }
}
