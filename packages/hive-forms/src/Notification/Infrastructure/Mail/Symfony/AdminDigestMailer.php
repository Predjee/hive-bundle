<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\BodyRendererInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailEnvelope;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailEnvelopes;
use Yiggle\Hive\Notification\Application\Mail\Digest\AdminDigest;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionAdminLinkInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Every valid receiver gets the summary in the role they have; receiver rules depend on answers, which a summary of
 * many submissions does not have.
 *
 * @internal
 */
final readonly class AdminDigestMailer implements AdminDigestMailerInterface
{
    public const string HTML_TEMPLATE = '@YiggleHive/notification/mail/admin_digest.html.twig';

    public const string TEXT_TEMPLATE = '@YiggleHive/notification/mail/admin_digest.txt.twig';

    public function __construct(
        private MailerInterface $mailer,
        private MailEnvelopes $envelopes,
        private TranslatorInterface $translator,
        private FormLocale $locale,
        private ?SubmissionAdminLinkInterface $links = null,
        private ?BodyRendererInterface $renderer = null,
    ) {
    }

    #[\Override]
    public function send(AdminDigest $digest): void
    {
        $this->locale->run($digest->form, function () use ($digest): void {
            $email = $this->email($digest);
            if ($email !== null) {
                $this->mailer->send($email);
            }
        });
    }

    private function email(AdminDigest $digest): ?TemplatedEmail
    {
        $form = $digest->form;
        $envelope = $this->envelopes->forForm($form);
        if ($envelope === null) {
            return null;
        }

        $email = new TemplatedEmail()
            ->from(new Address($envelope->fromEmail, $envelope->fromName))
            ->subject($this->translator->trans('yiggle_hive.mail.digest.subject', [
                '%count%' => $digest->count(),
                '%form%' => $form->getTitle(),
            ], 'yiggle_hive'))
            ->htmlTemplate(self::HTML_TEMPLATE)
            ->textTemplate(self::TEXT_TEMPLATE)
            ->context($this->context($digest, $envelope));
        if (! self::address($email, $form)) {
            return null;
        }
        $this->renderer?->render($email);

        return $email;
    }

    /**
     * @return array<string, mixed>
     */
    private function context(AdminDigest $digest, MailEnvelope $envelope): array
    {
        return [
            'hiveForm' => $digest->form,
            'branding' => $envelope->branding,
            'senderName' => $envelope->fromName,
            'count' => $digest->count(),
            'from' => $digest->from,
            'until' => $digest->until,
            'entries' => array_map($this->entry(...), $digest->submissions),
            'notes' => $digest->notes,
        ];
    }

    /**
     * A digest goes to every receiver with a valid address; their conditions are about single answers.
     *
     * @return bool whether anyone receives it
     */
    private static function address(TemplatedEmail $email, FormInterface $form): bool
    {
        $addressed = false;
        foreach ($form->getMailSettings()->adminMail()->receivers() as $receiver) {
            if (! filter_var($receiver['email'], \FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $recipient = new Address($receiver['email'], (string) ($receiver['name'] ?? ''));
            match ($receiver['receiverType'] ?? 'to') {
                'cc' => $email->addCc($recipient),
                'bcc' => $email->addBcc($recipient),
                default => $email->addTo($recipient),
            };
            $addressed = true;
        }

        return $addressed;
    }

    /**
     * @return array{reference: string, completedAt: \DateTimeImmutable|null, url: string|null}
     */
    private function entry(SubmissionInterface $submission): array
    {
        return [
            'reference' => $submission->getReference(),
            'completedAt' => $submission->getCompletedAt(),
            'url' => $this->links?->url($submission),
        ];
    }
}
