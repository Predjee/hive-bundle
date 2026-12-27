<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

/**
 * Whether visitors see a property, whether they filter on it and, for a number, how; a field left out keeps what the property has.
 *
 * @internal
 */
final readonly class AttributeFilteringInput
{
    public function __construct(
        public ?bool $filterable = null,
        public ?string $filterDisplay = null,
        public ?bool $shownToVisitors = null,
    ) {
    }
}
