<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

/**
 * What a run did.
 *
 * @api
 */
final readonly class SyncReport
{
    /**
     * @param array<string, string> $refused reason by external id; these products stay as they were
     */
    public function __construct(
        public int $created = 0,
        public int $changed = 0,
        public int $unchanged = 0,
        public array $refused = [],
    ) {
    }
}
