<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Event;

/**
 * Somebody wants no mailings any more: take them off the list. Dispatched in the request of the visitor or editor.
 *
 * @api
 */
final readonly class MailConsentWithdrawnEvent
{
    public function __construct(
        public string $contactId,
        public string $email,
        public \DateTimeImmutable $withdrawnAt,
    ) {
    }
}
