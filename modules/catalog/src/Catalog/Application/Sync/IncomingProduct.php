<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

/**
 * A product as another system has it. What it fills in is read-only here from then on; what it leaves out stays the
 * editors' own.
 *
 * @api
 */
final readonly class IncomingProduct
{
    /**
     * @param string                  $productType the code of a product type of this site
     * @param list<string>|null       $categories  external ids of categories; null leaves them to the editors
     * @param list<IncomingItem>|null $variants    all of them, one left out is switched off; null for a product without
     */
    public function __construct(
        public string $productType,
        public IncomingItem $item,
        public ?array $categories = null,
        public ?array $variants = null,
    ) {
    }
}
