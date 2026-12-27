<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

/**
 * One choice of a property, its label in the locale being edited; a new one without a code takes one from its label.
 *
 * @internal
 */
final readonly class ChoiceInput
{
    public function __construct(
        public ?string $code = null,
        public ?string $label = null,
    ) {
    }
}
