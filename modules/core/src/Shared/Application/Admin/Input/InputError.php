<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Input;

/**
 * One reason admin input is refused: the field it belongs to, and the message as an `admin` translation key.
 *
 * @api
 */
final readonly class InputError
{
    /**
     * @param string $property the payload key, possibly with a path behind it; empty when no field is to blame
     * @param array<string, string|int> $parameters placeholders of the message, such as `{max}`
     * @param array<string, string|int|null> $location where in a larger document, for a screen that points there
     */
    public function __construct(
        public string $property,
        public string $message,
        public array $parameters = [],
        public array $location = [],
    ) {
    }
}
