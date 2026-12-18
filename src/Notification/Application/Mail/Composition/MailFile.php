<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

/**
 * A file made for the mail, not uploaded with the submission.
 *
 * @internal
 */
final readonly class MailFile
{
    public function __construct(
        public string $content,
        public string $filename,
        public string $mimeType,
    ) {
    }
}
