<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Webhook\Message;

use Yiggle\Hive\Submission\Application\Message\AboutSubmissionInterface;

/**
 * Route it to an async transport.
 *
 * @api class name is stable for messenger routing (`framework.messenger.routing`); constructing or dispatching it is internal
 */
final readonly class SendWebhook implements AboutSubmissionInterface
{
    /**
     * @param string|null $occurrence tells repeated events of one submission apart, such as the second refund
     *
     * @internal
     */
    public function __construct(
        public string $submissionUuid,
        public string $webhookId,
        public string $event,
        public ?string $occurrence = null,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.webhook';
    }

    #[\Override]
    public function submissionUuid(): string
    {
        return $this->submissionUuid;
    }
}
