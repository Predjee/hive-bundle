<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

/**
 * What helps to find goods. With an item id, or an article number our catalogue has, the rest comes from there.
 *
 * @api
 */
final readonly class Clues
{
    /**
     * @param string|null $itemId  the product or variant in our own catalogue
     * @param string|null $picture a web address
     * @param string|null $place   where it lies, such as `A1-14`
     */
    public function __construct(
        public ?string $itemId = null,
        public ?string $articleNumber = null,
        public ?string $barcode = null,
        public ?string $picture = null,
        public ?string $place = null,
    ) {
    }
}
