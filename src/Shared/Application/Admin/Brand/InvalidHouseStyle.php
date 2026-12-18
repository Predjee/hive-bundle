<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Brand;

/**
 * The message is a translation key in the `admin` domain; the property names the field the editor has to change.
 *
 * @internal
 */
final class InvalidHouseStyle extends \InvalidArgumentException
{
    private function __construct(
        string $messageKey,
        public readonly string $property,
    ) {
        parent::__construct($messageKey);
    }

    public static function at(string $property, string $problem): self
    {
        return new self('yiggle_hive.brand.house_style.errors.' . $problem, $property);
    }
}
