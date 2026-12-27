<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * What a visitor told a finder, as the query string sends it: `step`, `item` and `lookup`. Unchecked input; the finder keeps
 * only what the catalogue knows.
 *
 * @internal
 */
final readonly class FinderRequest
{
    /**
     * @param array<array-key, mixed> $answers by the code of the question
     * @param array<array-key, mixed> $lookups text by the key of the lookup
     */
    public function __construct(
        public array $answers = [],
        public string $item = '',
        public array $lookups = [],
    ) {
    }

    /**
     * @param array<array-key, mixed> $query
     */
    public static function fromQuery(array $query): self
    {
        return new self(
            \is_array($query['step'] ?? null) ? $query['step'] : [],
            \is_string($query['item'] ?? null) ? $query['item'] : '',
            \is_array($query['lookup'] ?? null) ? $query['lookup'] : [],
        );
    }
}
