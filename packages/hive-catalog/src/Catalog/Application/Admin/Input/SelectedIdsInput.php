<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The rows an editor selected in a list.
 *
 * @internal
 */
final readonly class SelectedIdsInput
{
    /**
     * @param list<string> $ids
     */
    public function __construct(
        #[Assert\All([new Assert\Type('string')])]
        public array $ids = [],
    ) {
    }
}
