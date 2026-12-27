<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * Adds units to a counted item, or takes them with a negative `delta`.
 *
 * @internal
 */
final readonly class AdjustStockMessage
{
    public function __construct(
        public string $itemId,
        public int $delta,
    ) {
    }
}
