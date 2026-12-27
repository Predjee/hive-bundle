<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * A product type: its properties in order and the axes its variants differ in. A list left out keeps what the type has.
 *
 * @internal
 */
final readonly class ProductTypeInput
{
    /**
     * @param list<ProductTypeAttributeInput>|null $attributes
     * @param list<string>|null                    $axes       property ids
     */
    public function __construct(
        public ?string $code = null,
        public ?string $label = null,
        #[Assert\Valid]
        public ?array $attributes = null,
        #[Assert\All([new Assert\Type('string')])]
        public ?array $axes = null,
        public ?string $externalId = null,
        public int|string|null $lowStockAt = null,
    ) {
    }
}
