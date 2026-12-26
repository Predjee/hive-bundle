<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\SiteBrandingInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\CartLinkInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\CartMailerInterface;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Model\CartLine;

/**
 * @internal
 */
final readonly class CartMailer implements CartMailerInterface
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
    public function mail(Cart $cart, string $email, string $site, string $locale, string $url, ?string $withdrawUrl = null): void
    {
        $mail = new TemplatedEmail()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($email)
            ->subject($this->translator->trans($withdrawUrl === null ? 'yiggle_hive.shop.cart_mail.subject' : 'yiggle_hive.shop.cart_mail.reminder_subject', [], 'yiggle_hive', $locale))
            ->htmlTemplate('@YiggleHive/shop/mail/cart.html.twig')
            ->textTemplate('@YiggleHive/shop/mail/cart.txt.twig')
            ->context([
                'branding' => $this->branding->ofSite($site, $locale),
                'senderName' => $this->fromName,
                'lines' => array_map(static fn (CartLine $line): array => [
                    'name' => $line->getName(),
                    'units' => $line->getUnits(),
                ], $cart->getLines()),
                'url' => $url,
                'days' => CartLinkInterface::DAYS,
                'withdrawUrl' => $withdrawUrl,
                'language' => $locale,
            ]);
        if ($withdrawUrl !== null) {
            $mail->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $withdrawUrl . '>')->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        }
        $this->mailer->send($mail);
    }
}
