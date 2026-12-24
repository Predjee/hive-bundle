<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Yiggle\Hive\Shared\Domain\Types;

/**
 * @phpstan-import-type Config from Types
 *
 * @internal
 */
final readonly class FieldInput
{
    /**
     * @param Config $rawConfig the settings of the field type
     */
    public function __construct(
        public string $type,
        public string $name,
        public string $label,
        public array $rawConfig = [],
    ) {
    }
}
