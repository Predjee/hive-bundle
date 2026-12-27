<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Yiggle\Hive\Shop\Application\Cart\Later\CartLink;
use Yiggle\Hive\Shop\Application\Cart\Later\CartMailerInterface;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Model\CartLine;

/**
 * @internal
 */
final readonly class CartMailer implements CartMailerInterface
{
    public function __construct(
        private CustomerMailer $mailer,
    ) {
    }

    #[\Override]
    public function mail(Cart $cart, string $email, string $site, string $locale, string $url, ?string $withdrawUrl = null): void
    {
        $this->mailer->send(new CustomerMail(new CustomerAddress($email, $site, $locale, $withdrawUrl), 'cart', $withdrawUrl === null ? 'yiggle_hive.shop.cart_mail.subject' : 'yiggle_hive.shop.cart_mail.reminder_subject', context: [
            'lines' => array_map(static fn (CartLine $line): array => [
                'name' => $line->getName(),
                'units' => $line->getUnits(),
            ], $cart->getLines()),
            'url' => $url,
            'days' => CartLink::DAYS,
        ]));
    }
}
