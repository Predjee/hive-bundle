<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Discount\Domain\Model\DiscountStanding;

/**
 * What the discount list is narrowed to: a search, the forms the editor may not see, and where the discounts stand
 * at `now` (`null` for all).
 *
 * @internal
 */
final readonly class DiscountListCriteria
{
    /**
     * @param list<string> $deniedForms leaves out discounts limited to one of these forms
     */
    public function __construct(
        public \DateTimeImmutable $now,
        public ?string $search = null,
        public array $deniedForms = [],
        public ?DiscountStanding $standing = null,
    ) {
    }
}
