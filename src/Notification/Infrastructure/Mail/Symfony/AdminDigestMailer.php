<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\BodyRendererInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Notification\Application\Mail\Branding\MailBrandingResolver;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailSender;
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
        private MailSender $sender,
        private MailBrandingResolver $branding,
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
        $sender = $this->sender->of($form);
        if ($sender === null) {
            return null;
        }

        $email = new TemplatedEmail()
            ->from(new Address($sender['email'], $sender['name']))
            ->subject($this->translator->trans('yiggle_hive.mail.digest.subject', [
                '%count%' => $digest->count(),
                '%form%' => $form->getTitle(),
            ], 'yiggle_hive'))
            ->htmlTemplate(self::HTML_TEMPLATE)
            ->textTemplate(self::TEXT_TEMPLATE)
            ->context([
                'hiveForm' => $form,
                'branding' => $this->branding->resolve($form, null, $this->locale->of($form)),
                'senderName' => $sender['name'],
                'count' => $digest->count(),
                'from' => $digest->from,
                'until' => $digest->until,
                'entries' => array_map($this->entry(...), $digest->submissions),
                'notes' => $digest->notes,
            ]);

        $hasReceiver = false;
        foreach ($form->getMailSettings()->adminMail()->receivers() as $receiver) {
            $address = $receiver['email'];
            if (! filter_var($address, \FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $recipient = new Address($address, (string) ($receiver['name'] ?? ''));
            match ($receiver['receiverType'] ?? 'to') {
                'cc' => $email->addCc($recipient),
                'bcc' => $email->addBcc($recipient),
                default => $email->addTo($recipient),
            };
            $hasReceiver = true;
        }
        if (! $hasReceiver) {
            return null;
        }

        $this->renderer?->render($email);

        return $email;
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
