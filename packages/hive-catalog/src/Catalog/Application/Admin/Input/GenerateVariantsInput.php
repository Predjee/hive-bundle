<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The choices to combine per axis and how the article numbers of the new variants are made.
 *
 * @internal
 */
final readonly class GenerateVariantsInput
{
    /**
     * @param array<string, list<string>> $axes choice codes by axis property code
     */
    public function __construct(
        #[Assert\All([new Assert\Type('array'), new Assert\All([new Assert\Type('string')])])]
        public array $axes = [],
        public string $skuPattern = '',
    ) {
    }
}
