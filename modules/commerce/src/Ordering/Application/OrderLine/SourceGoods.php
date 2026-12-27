<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

/**
 * What whoever packs a line has to know.
 *
 * @api
 */
final readonly class SourceGoods
{
    /**
     * @param string|null $customerText what the customer wants on it, such as a name to engrave, one text on each line
     * @param string|null $contents     what is in it when it is a set, one part on each line
     */
    public function __construct(
        public ?string $articleNumber = null,
        public ?string $customerText = null,
        public ?string $contents = null,
    ) {
    }
}
