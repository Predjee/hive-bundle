<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Job\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * Works through the next items of a job, then queues itself again until the job is done.
 *
 * @internal
 */
final readonly class RunCatalogJob implements QueuedMessageInterface
{
    public function __construct(
        public string $jobId,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.catalog_job';
    }
}
