<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\SiteBrandingInterface;
use Yiggle\Hive\Returns\Application\ReturnMailerInterface;
use Yiggle\Hive\Returns\Application\ReturnSite;

/**
 * @internal
 */
final readonly class ReturnMailer implements ReturnMailerInterface
{
    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private SiteBrandingInterface $branding,
        private ReturnSite $site,
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_email')]
        private string $fromEmail,
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_name')]
        private string $fromName,
    ) {
    }

    #[\Override]
    public function send(string $mail, ?string $email, string $locale, array $context): void
    {
        $site = $this->site->address($locale);
        $subject = $this->translator->trans('yiggle_hive.returns.mail.' . $mail . '.subject', [
            '%number%' => $context['number'],
        ], 'yiggle_hive', $locale);
        $this->mailer->send(new TemplatedEmail()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($email ?? $this->fromEmail)
            ->subject($subject)
            ->htmlTemplate('@YiggleHive/returns/mail/' . $mail . '.html.twig')
            ->textTemplate('@YiggleHive/returns/mail/' . $mail . '.txt.twig')
            ->context([
                ...$context,
                'subject' => $subject,
                'site' => $site,
                'branding' => $this->branding->ofSite($site, $locale),
                'senderName' => $this->fromName,
                'language' => $locale,
            ]));
    }
}
