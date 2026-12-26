<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Review;

/**
 * The handler returns the changed review.
 *
 * @internal
 */
final readonly class ModifyReviewMessage
{
    public function __construct(
        public string $id,
        public ReviewInput $input,
    ) {
    }
}
