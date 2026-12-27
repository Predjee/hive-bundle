<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

/**
 * A tab of the product form, its label in the locale being edited; a new one without a code takes one from its label.
 *
 * @internal
 */
final readonly class AttributeGroupInput
{
    public function __construct(
        public ?string $code = null,
        public ?string $label = null,
        public ?int $position = null,
        public ?string $externalId = null,
    ) {
    }
}
