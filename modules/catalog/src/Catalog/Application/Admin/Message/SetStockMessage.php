<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * Counts a product without variants or a variant at `onHand` units; null stops counting it.
 *
 * @internal
 */
final readonly class SetStockMessage
{
    public function __construct(
        public string $itemId,
        public ?int $onHand,
    ) {
    }
}
