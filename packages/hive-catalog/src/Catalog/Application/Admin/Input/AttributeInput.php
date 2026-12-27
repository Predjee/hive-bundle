<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

/**
 * What a property is and where it shows, in the locale being edited; how it behaves is `AttributeBehaviourInput`,
 * read from the same form. Null keeps what the property has.
 *
 * @internal
 */
final readonly class AttributeInput
{
    public function __construct(
        public ?string $code = null,
        public ?string $label = null,
        public ?string $help = null,
        public ?string $type = null,
        public ?string $group = null,
        public ?int $position = null,
    ) {
    }
}
