<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * The rates a rate issue names, as percentages, and the day a change takes effect.
 *
 * @internal
 */
final readonly class ShopSetupRate
{
    public function __construct(
        public TaxCategory $category,
        public ?string $rate = null,
        public ?string $otherRate = null,
        public ?\DateTimeImmutable $date = null,
    ) {
    }
}
