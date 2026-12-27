<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Admin\Message;

/**
 * So many units of one product are in the boxes now.
 *
 * @internal
 */
final readonly class PickMessage
{
    /**
     * @param bool $noMore there are no more on the shelf
     */
    public function __construct(
        public string $roundId,
        public string $product,
        public int $units,
        public bool $noMore,
    ) {
    }
}
