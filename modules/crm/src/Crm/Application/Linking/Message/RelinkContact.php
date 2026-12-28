<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking\Message;

use Yiggle\Hive\Submission\Application\Message\AboutSubmissionInterface;

/**
 * The address of a submission was corrected, so it may belong to somebody else.
 *
 * @api
 */
final readonly class RelinkContact implements AboutSubmissionInterface
{
    public function __construct(
        public string $submissionUuid,
        public string $previousEmail,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.contact';
    }

    #[\Override]
    public function submissionUuid(): string
    {
        return $this->submissionUuid;
    }
}
