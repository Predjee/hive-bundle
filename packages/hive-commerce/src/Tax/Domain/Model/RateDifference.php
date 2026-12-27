<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Domain\Model;

/**
 * The official rates beside the one the shop charges, in basis points.
 *
 * @internal
 */
final readonly class RateDifference
{
    /**
     * @param list<int> $official the one that applies for a standard rate, the ones listed for an ambiguous or
     *                            a reduced rate
     * @param int|null  $shop     null while the shop has no rate
     */
    public function __construct(
        public array $official,
        public ?int $shop,
    ) {
        if ($official === []) {
            throw new \InvalidArgumentException('A finding names at least one official rate.');
        }
    }
}
