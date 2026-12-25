<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

/**
 * A choice of a property by the code the source knows it by. When the property does not offer it yet, it is added with
 * these labels; one that is there keeps the labels editors gave it.
 *
 * @api
 */
final readonly class IncomingChoice
{
    /**
     * @param array<string, string> $labels by language; the code when empty
     */
    public function __construct(
        public string $code,
        public array $labels = [],
    ) {
    }
}
