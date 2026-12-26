<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\SiteBrandingInterface;
use Yiggle\Hive\Submission\Application\Later\AnswersForLater;
use Yiggle\Hive\Submission\Application\Later\LaterMailerInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;

/**
 * @internal
 */
final readonly class LaterMailer implements LaterMailerInterface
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
    public function send(string $email, FormInterface $form, string $url, string $locale): void
    {
        $this->mailer->send(new TemplatedEmail()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($email)
            ->subject($this->translator->trans('yiggle_hive.submission.later.mail.subject', [
                '%form%' => $form->getTitle(),
            ], 'yiggle_hive', $locale))
            ->htmlTemplate('@YiggleHive/submission/mail/later.html.twig')
            ->textTemplate('@YiggleHive/submission/mail/later.txt.twig')
            ->context([
                'branding' => $this->branding->ofSite(UrlOrigin::of($url), $locale),
                'senderName' => $this->fromName,
                'title' => $form->getTitle(),
                'url' => $url,
                'days' => AnswersForLater::DAYS,
                'language' => $locale,
            ]));
    }
}
