<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Kind;

/**
 * How a starter field sits on its step.
 *
 * @api
 */
final readonly class StarterPlacement
{
    /**
     * @param int         $width     columns of the twelve in a row
     * @param string|null $shownWith the name of an earlier checkbox in the same step it shows with
     */
    public function __construct(
        public bool $required = false,
        public int $width = 12,
        public ?string $shownWith = null,
    ) {
    }
}
