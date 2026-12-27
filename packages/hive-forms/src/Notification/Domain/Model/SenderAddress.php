<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Domain\Model;

/**
 * An address mails can be sent from. Sending and the setup check share this one rule, so the check never passes an
 * address the mailer refuses.
 *
 * @internal
 */
final readonly class SenderAddress
{
    private function __construct(
        public string $email,
    ) {
    }

    /**
     * Null for an empty or invalid address, such as "example@localhost".
     */
    public static function tryFrom(?string $email): ?self
    {
        $email = trim($email ?? '');

        return filter_var($email, \FILTER_VALIDATE_EMAIL) === false ? null : new self($email);
    }
}
