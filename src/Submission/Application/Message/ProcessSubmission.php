<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Message;

/**
 * Route it to an async transport.
 *
 * @api class name is stable for messenger routing (`framework.messenger.routing`); constructing or dispatching it is internal
 */
final class ProcessSubmission implements AboutSubmissionInterface
{
    /**
     * @internal
     */
    public function __construct(
        public string $submissionUuid
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.confirmation';
    }

    #[\Override]
    public function submissionUuid(): string
    {
        return $this->submissionUuid;
    }
}
