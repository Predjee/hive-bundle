<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

/**
 * What a run did.
 *
 * @api
 */
final readonly class FeedReport
{
    /**
     * @param list<string> $unknown article numbers that are not in the catalogue
     */
    public function __construct(
        public int $changed = 0,
        public int $unchanged = 0,
        public array $unknown = [],
    ) {
    }
}
