<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * A category in the locale being edited: its name and URL part, its place among its siblings and its products in
 * order. Moving it to another parent is its own change.
 *
 * @internal
 */
final readonly class CategoryInput
{
    /**
     * @param list<string>|null $products ids in order; null keeps the order there is
     */
    public function __construct(
        public ?string $name = null,
        public ?string $slug = null,
        public ?int $position = null,
        public ?string $externalId = null,
        #[Assert\All([new Assert\Type('string')])]
        public ?array $products = null,
    ) {
    }
}
