<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

/**
 * @internal
 */
final readonly class RemovePromotionMessage
{
    public function __construct(
        public string $id,
    ) {
    }
}
