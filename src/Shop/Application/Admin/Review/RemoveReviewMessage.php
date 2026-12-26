<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Review;

/**
 * @internal
 */
final readonly class RemoveReviewMessage
{
    public function __construct(
        public string $id,
    ) {
    }
}
