<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Definition;

/**
 * What a field asks, as it was when a submission answered it.
 *
 * @api
 */
final readonly class FieldQuestion
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $type,
        public array $config = [],
    ) {
    }
}
