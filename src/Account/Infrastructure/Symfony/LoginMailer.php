<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Login\AccountKeys;
use Yiggle\Hive\Account\Application\Login\LoginMailerInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Notification\Application\Mail\Branding\SiteBrandingInterface;

/**
 * @internal
 */
final readonly class LoginMailer implements LoginMailerInterface
{
    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private SiteBrandingInterface $branding,
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_email')]
        private string $fromEmail,
        #[Autowire(param: 'yiggle_hive.notifiers.email.default_from_name')]
        private string $fromName,
    ) {
    }

    #[\Override]
    public function send(string $email, Person $person, string $url, string $site, string $locale): void
    {
        $this->mailer->send(new TemplatedEmail()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($email)
            ->subject($this->translator->trans('yiggle_hive.account.mail.subject', [
                '%site%' => $this->fromName,
            ], 'yiggle_hive', $locale))
            ->htmlTemplate('@YiggleHive/account/mail/login.html.twig')
            ->textTemplate('@YiggleHive/account/mail/login.txt.twig')
            ->context([
                'branding' => $this->branding->ofSite($site, $locale),
                'senderName' => $this->fromName,
                'person' => $person,
                'url' => $url,
                'minutes' => AccountKeys::LINK_MINUTES,
                'language' => $locale,
            ]));
    }
}
