<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * One question of a finder, such as the make of a car.
 *
 * @api
 */
final readonly class FinderStep
{
    /**
     * @param array<array-key, string> $choices label by value: only what still leads to something
     * @param string|null              $chosen  null until the visitor chose
     */
    public function __construct(
        public string $code,
        public string $label,
        public array $choices,
        public ?string $chosen = null,
    ) {
    }
}
