<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

/**
 * The handler returns the new promotion.
 *
 * @internal
 */
final readonly class CreatePromotionMessage
{
    public function __construct(
        public PromotionInput $input,
        public string $locale,
    ) {
    }
}
