<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Definition;

/**
 * @api
 */
final readonly class StepText
{
    public function __construct(
        public string $title,
        public string $instruction = '',
    ) {
    }
}
