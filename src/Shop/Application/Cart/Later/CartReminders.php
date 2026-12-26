<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart\Later;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyersInterface;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * One reminder of a cart that was left, to who agreed to mailings.
 *
 * @internal
 */
final readonly class CartReminders
{
    /**
     * A reminder that could not go out in time is no use any more.
     */
    private const string TOO_LATE = '-2 days';

    public function __construct(
        private CartRepositoryInterface $carts,
        private CartLinkInterface $link,
        private CartMailerInterface $mailer,
        private MailableBuyersInterface $buyers,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.cart_reminder_hours')]
        private int $hours = 0,
    ) {
    }

    /**
     * @return int how many were reminded
     */
    public function remind(): int
    {
        if ($this->hours < 1) {
            return 0;
        }
        $until = $this->clock->now()->modify(\sprintf('-%d hours', $this->hours));
        $reminded = 0;
        foreach ($this->carts->leftBehind($until->modify(self::TOO_LATE), $until) as $cart) {
            $reminded += $this->remindOf($cart) ? 1 : 0;
        }

        return $reminded;
    }

    private function remindOf(Cart $cart): bool
    {
        $buyer = $this->buyers->find((string) $cart->getBuyerId());
        // Marked first: rather no reminder than two.
        $this->carts->reminded($cart, $this->clock->now());
        if ($buyer === null) {
            return false;
        }
        $site = (string) $cart->getSite();
        $locale = (string) $cart->getLocale();
        $this->mailer->mail($cart, $buyer->email, $site, $locale, $this->link->to($cart, $site, $locale), $buyer->withdrawUrl);

        return true;
    }
}
