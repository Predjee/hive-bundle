<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Message;

/**
 * Works through the job's next batch, then queues itself again until the job is done.
 *
 * @internal
 */
final readonly class RunCatalogJob
{
    public function __construct(
        public string $jobId,
    ) {
    }
}
