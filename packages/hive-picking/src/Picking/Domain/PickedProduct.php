<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain;

/**
 * What somebody looks for on a shelf.
 *
 * @internal
 */
final readonly class PickedProduct
{
    /**
     * @param string|null $itemId null when it is not in the catalogue any more
     */
    public function __construct(
        public ?string $itemId,
        public string $label,
        public ?string $articleNumber = null,
        public ?string $barcode = null,
        public ?string $picture = null,
        public ?string $place = null,
    ) {
    }

    /**
     * The same product in several orders is one stop.
     */
    public function key(): string
    {
        return $this->itemId ?? substr(hash('sha256', $this->articleNumber . '|' . $this->label), 0, 36);
    }
}
