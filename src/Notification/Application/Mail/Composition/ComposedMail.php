<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

/**
 * @internal
 */
final readonly class ComposedMail
{
    /**
     * @param array<string, mixed> $context template context
     */
    public function __construct(
        public MailEnvelope $envelope,
        public string $subject,
        public array $context,
        public MailAttachments $attachments = new MailAttachments(),
    ) {
    }
}
