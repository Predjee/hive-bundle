<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\SiteBrandingInterface;
use Yiggle\Hive\Shop\Application\Stock\StockAlertMailerInterface;
use Yiggle\Hive\Shop\Domain\Model\StockAlert;

/**
 * @internal
 */
final readonly class StockAlertMailer implements StockAlertMailerInterface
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
    public function mail(StockAlert $alert, string $name, string $url): void
    {
        $locale = $alert->getLocale();
        $this->mailer->send(new TemplatedEmail()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($alert->getEmail())
            ->subject($this->translator->trans('yiggle_hive.shop.stock_alert.mail.subject', [
                '{name}' => $name,
            ], 'yiggle_hive', $locale))
            ->htmlTemplate('@YiggleHive/shop/mail/back_in_stock.html.twig')
            ->textTemplate('@YiggleHive/shop/mail/back_in_stock.txt.twig')
            ->context([
                'branding' => $this->branding->ofSite($alert->getSite(), $locale),
                'senderName' => $this->fromName,
                'name' => $name,
                'url' => $url,
                'language' => $locale,
            ]));
    }
}
