<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking\Message;

use Yiggle\Hive\Submission\Application\Message\AboutSubmissionInterface;

/**
 * @internal
 */
final readonly class LinkContact implements AboutSubmissionInterface
{
    public function __construct(
        public string $submissionUuid,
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
