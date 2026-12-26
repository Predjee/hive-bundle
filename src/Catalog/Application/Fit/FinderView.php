<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * How far a visitor is in saying which one they have: the questions so far, then the one found or the few to pick from.
 *
 * @api
 */
final readonly class FinderView
{
    /**
     * @param string                                                            $code    of the property that says what products fit
     * @param string                                                            $asks    what is looked for, such as *Car*
     * @param list<FinderStep>                                                  $steps   the questions answered, and the next one
     * @param list<Subject>                                                     $matches to pick from, once there is nothing more to ask
     * @param Subject|null                                                      $found   the one the visitor has
     * @param list<array{key: string, label: string, sent: string, failed: bool}> $lookups other ways to find it, such as a licence plate
     */
    public function __construct(
        public string $code,
        public string $asks,
        public array $steps = [],
        public array $matches = [],
        public ?Subject $found = null,
        public array $lookups = [],
    ) {
    }
}
