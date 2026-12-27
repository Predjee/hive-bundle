<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The records an editor marked in a list to do something with at once. The admin sends a longer list in parts.
 *
 * @internal
 */
final readonly class BatchInput
{
    public const int MAX = 100;

    /**
     * @param list<string> $ids
     */
    public function __construct(
        #[Assert\Count(min: 1, max: self::MAX)]
        #[Assert\All([new Assert\Type('string')])]
        public array $ids = [],
    ) {
    }
}
