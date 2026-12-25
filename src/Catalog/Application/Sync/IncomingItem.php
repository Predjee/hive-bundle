<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

/**
 * What another system says about a product, or about one of its variants.
 *
 * @api
 */
final readonly class IncomingItem
{
    /**
     * @param string               $externalId the source's own key, which finds the item again next time
     * @param string|null          $sku        required for what is sold: a product without variants, and each variant
     * @param bool|null            $enabled    null leaves switching a product on and off to the editors
     * @param array<string, mixed> $values     by property code, as the property's form field holds them: text, a number,
     *                                         a boolean, a list. A choice is its code or an IncomingChoice. A translated
     *                                         property takes its values by language. Null empties a property; one left out
     *                                         stays the editors' own.
     */
    public function __construct(
        public string $externalId,
        public ?string $sku = null,
        public array $values = [],
        public ?bool $enabled = null,
    ) {
    }
}
