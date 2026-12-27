<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Event;

/**
 * Somebody said yes to mailings, such as to add them to the tool that sends them. Dispatched on the queue, so a listener may be slow.
 *
 * @api
 */
final readonly class MailConsentGivenEvent
{
    /**
     * @param string $words what they said yes to
     */
    public function __construct(
        public string $contactId,
        public string $email,
        public string $words,
        public \DateTimeImmutable $givenAt,
    ) {
    }
}
