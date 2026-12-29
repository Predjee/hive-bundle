<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Sends a mail of your own to who sent a form: from the sender of the form, in its look, to the address its confirmation goes to.
 *
 * @api
 *
 * @use-only
 */
interface OwnMailInterface
{
    /**
     * @param string               $template without its ending, such as `mail/changed` for `mail/changed.html.twig` and `mail/changed.txt.twig`. It gets `subject`,
     *                                       `branding`, `senderName` and `language` too; extend `@YiggleHive/notification/mail/_layout.html.twig`.
     * @param array<string, mixed> $context  what your template reads
     *
     * @return bool false when the form asks for no address, or has no sender
     */
    public function send(SubmissionInterface $submission, string $subject, string $template, array $context = []): bool;
}
