<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

/**
 * The handler returns the changed promotion.
 *
 * @internal
 */
final readonly class ModifyPromotionMessage
{
    public function __construct(
        public string $id,
        public PromotionInput $input,
        public string $locale,
    ) {
    }
}
