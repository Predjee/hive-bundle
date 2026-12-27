<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

/**
 * What a customer filled in.
 *
 * @internal
 */
final readonly class WrittenReview
{
    public function __construct(
        public string $productId,
        public int $stars,
        public string $text,
        public string $name,
    ) {
    }
}
