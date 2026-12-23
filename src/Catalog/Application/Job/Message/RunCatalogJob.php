<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Job\Message;

/**
 * Works through the next items of a job, then queues itself again until the job is done.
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
