<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The first combinations of axis value codes the editor is about to make, to show their article numbers.
 *
 * @internal
 */
final readonly class ExampleSkusInput
{
    public const int MAX = 3;

    /**
     * @param list<list<string>> $combinations axis value codes in axis order
     */
    public function __construct(
        #[Assert\Count(max: self::MAX)]
        #[Assert\All([new Assert\Type('array'), new Assert\All([new Assert\Type('string')])])]
        public array $combinations = [],
        public string $skuPattern = '',
    ) {
    }
}
