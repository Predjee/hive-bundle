<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * What other products fit: a car, a printer, a bicycle. It is a product of its own, for sale or not.
 *
 * @api
 */
final readonly class Subject
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $url = null,
    ) {
    }
}
