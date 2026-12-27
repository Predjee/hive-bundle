<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * How an uploaded file is read: its format, the column each field comes from, whether it is only a trial run
 * and whether names that are no choices yet become them.
 *
 * @internal
 */
final readonly class StartImportInput
{
    /**
     * @param list<string> $mapping the field of each column, empty to skip it
     */
    public function __construct(
        public string $format = '',
        #[Assert\All([new Assert\Type('string')])]
        public array $mapping = [],
        public bool $trial = true,
        public bool $newChoices = false,
    ) {
    }
}
