<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\Message;

/**
 * Goods get a place, known by its code.
 *
 * @internal
 */
final readonly class PutInMessage
{
    /**
     * @param bool $isNew they are not in the stock yet
     */
    public function __construct(
        public string $place,
        public string $itemId,
        public int $units,
        public bool $isNew,
    ) {
    }
}
