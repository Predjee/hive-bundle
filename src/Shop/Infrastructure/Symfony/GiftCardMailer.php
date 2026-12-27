<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Yiggle\Hive\Shop\Application\GiftCard\GiftCardMailerInterface;

/**
 * @internal
 */
final readonly class GiftCardMailer implements GiftCardMailerInterface
{
    public function __construct(
        private CustomerMailer $mailer,
    ) {
    }

    #[\Override]
    public function send(string $email, array $cards, string $site, string $locale): void
    {
        $this->mailer->send(new CustomerMail(new CustomerAddress($email, $site, $locale), 'gift_card', 'yiggle_hive.shop.gift_card.mail.subject', context: [
            'cards' => $cards,
            'url' => $site,
        ]));
    }
}
