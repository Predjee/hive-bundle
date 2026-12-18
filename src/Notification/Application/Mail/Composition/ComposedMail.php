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
        public string $fromEmail,
        public string $fromName,
        public string $subject,
        public string $htmlTemplate,
        public string $textTemplate,
        public array $context,
        public MailAttachments $attachments = new MailAttachments(),
    ) {
    }
}
