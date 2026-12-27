<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\SiteBrandingInterface;

/**
 * In the house style of the site and with its sender.
 *
 * @internal
 */
final readonly class CustomerMailer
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

    public function send(CustomerMail $mail): void
    {
        $email = new TemplatedEmail()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($mail->to->email)
            ->subject($this->translator->trans($mail->subject, $mail->subjectParameters, 'yiggle_hive', $mail->to->locale))
            ->htmlTemplate('@YiggleHive/shop/mail/' . $mail->template . '.html.twig')
            ->textTemplate('@YiggleHive/shop/mail/' . $mail->template . '.txt.twig')
            ->context([
                ...$mail->context,
                'branding' => $this->branding->ofSite($mail->to->site, $mail->to->locale),
                'senderName' => $this->fromName,
                'withdrawUrl' => $mail->to->withdrawUrl,
                'language' => $mail->to->locale,
            ]);
        if ($mail->to->withdrawUrl !== null) {
            $email->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $mail->to->withdrawUrl . '>')->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        }
        $this->mailer->send($email);
    }
}
