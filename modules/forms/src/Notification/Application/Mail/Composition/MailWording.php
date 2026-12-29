<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

/**
 * A subject and a text for a mail, as plain text.
 *
 * @api
 */
final readonly class MailWording
{
    public function __construct(
        public string $subject,
        public string $text,
    ) {
    }
}
