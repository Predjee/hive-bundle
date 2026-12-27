<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * What a product fits, for its page.
 *
 * @api
 */
final readonly class FitView
{
    /**
     * @param string        $code     of the property
     * @param string        $label    of the property, such as *Fits*
     * @param string        $asks     what it fits, such as *Car*
     * @param bool          $fitsAll  it names nothing and so fits everything
     * @param list<Subject> $subjects the first of what it fits, by name
     * @param int           $total    how many it fits
     */
    public function __construct(
        public string $code,
        public string $label,
        public string $asks,
        public bool $fitsAll,
        public array $subjects,
        public int $total,
    ) {
    }
}
