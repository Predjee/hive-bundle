<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Message;

/**
 * The daily summary of one form, so a failure retries that form only. Route it to an async transport.
 *
 * @api class name is stable for messenger routing (`framework.messenger.routing`); constructing or dispatching it is internal
 */
final readonly class SendAdminDigest
{
    /**
     * @internal
     */
    public function __construct(
        public string $formUuid,
    ) {
    }
}
