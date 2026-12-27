<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * A choice added to a property where it is chosen, by its name in one language. The handler returns the choice; one
 * with that name already is returned instead of a second; an empty name is refused as on the property's own screen.
 *
 * @internal
 */
final readonly class OfferChoiceMessage
{
    public function __construct(
        public string $attributeId,
        public string $label,
        public string $locale,
    ) {
    }
}
