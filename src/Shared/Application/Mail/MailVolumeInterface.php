<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Mail;

/**
 * Hosting limits count recipients, so a mail to three addresses counts three.
 *
 * @internal
 */
interface MailVolumeInterface
{
    public function record(int $recipients): void;

    /**
     * Recipients of the mails handed to the mailer in the last 24 hours.
     */
    public function lastDay(): int;
}
