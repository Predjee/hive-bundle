<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Domain\Model;

/**
 * Which webhook was called where, about what.
 *
 * @internal
 */
final readonly class WebhookCall
{
    public function __construct(
        public string $formUuid,
        public string $webhookId,
        public string $submissionUuid,
        public string $event,
        public string $url,
    ) {
    }
}
