<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The filters a category page offers: property codes and `available`; empty is every filter its products have, and
 * left out keeps what the category has.
 *
 * @internal
 */
final readonly class CategoryFiltersInput
{
    /**
     * @param list<string>|null $filters
     */
    public function __construct(
        #[Assert\All([new Assert\Type('string')])]
        public ?array $filters = null,
    ) {
    }
}
