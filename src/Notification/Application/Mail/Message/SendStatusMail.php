<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Message;

use Yiggle\Hive\Submission\Application\Message\AboutSubmissionInterface;

/**
 * Route it to an async transport.
 *
 * @api
 */
final readonly class SendStatusMail implements AboutSubmissionInterface
{
    /**
     * @param string|null $occurrence tells repeated mails of one type apart, such as the second refund; each is sent once
     */
    public function __construct(
        public string $submissionUuid,
        public string $type,
        public ?string $occurrence = null,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.' . $this->type;
    }

    #[\Override]
    public function submissionUuid(): string
    {
        return $this->submissionUuid;
    }
}
