<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Measurement;

/**
 * A unit of a measurement family: how many base units it is, as an exact whole number.
 *
 * @api
 */
final readonly class Unit
{
    public function __construct(
        public string $code,
        public string $symbol,
        public int $factor,
    ) {
        if (preg_match('/^[a-z][a-z0-9_]{0,19}$/D', $code) !== 1 || $symbol === '' || $factor < 1) {
            throw new \InvalidArgumentException(\sprintf('Unit "%s" needs a lowercase code, a symbol and a factor of at least 1.', $code));
        }
    }
}
