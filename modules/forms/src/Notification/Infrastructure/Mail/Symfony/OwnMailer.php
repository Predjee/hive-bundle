<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailEnvelopes;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\OwnMailInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class OwnMailer implements OwnMailInterface
{
    public function __construct(
        private MailerInterface $mailer,
        private MailEnvelopes $envelopes,
        private CustomerMailerInterface $customers,
        private FormLocaleInterface $locale,
    ) {
    }

    #[\Override]
    public function send(SubmissionInterface $submission, string $subject, string $template, array $context = []): bool
    {
        $email = $this->customers->customerAddress($submission);
        $envelope = $email === null ? null : $this->envelopes->for($submission->getForm(), $submission);
        if ($email === null || $envelope === null) {
            return false;
        }
        $this->mailer->send(new TemplatedEmail()
            ->from(new Address($envelope->fromEmail, $envelope->fromName))
            ->to($email)
            ->subject($subject)
            ->htmlTemplate($template . '.html.twig')
            ->textTemplate($template . '.txt.twig')
            ->context([
                ...$context,
                'subject' => $subject,
                'branding' => $envelope->branding,
                'senderName' => $envelope->fromName,
                'language' => $this->locale->of($submission->getForm()),
            ]));

        return true;
    }
}
