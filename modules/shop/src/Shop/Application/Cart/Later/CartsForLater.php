<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart\Later;

use Yiggle\Hive\Shop\Application\Cart\AddedToCart;
use Yiggle\Hive\Shop\Application\Cart\CartEditor;
use Yiggle\Hive\Shop\Application\Cart\WantedItem;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * A cart to go on with another day or on another device, mailed when somebody asks for it.
 *
 * @internal
 */
final readonly class CartsForLater
{
    public function __construct(
        private CartRepositoryInterface $carts,
        private CartEditor $editor,
        private CartLink $link,
        private CartMailerInterface $mailer,
    ) {
    }

    /**
     * False when there is nothing in it.
     */
    public function mail(string $token, string $email, string $site, string $locale): bool
    {
        $cart = $this->carts->find($token);
        if ($cart === null || $cart->getLines() === []) {
            return false;
        }
        $this->mailer->mail($cart, $email, $site, $locale, $this->link->to($cart, $site, $locale));

        return true;
    }

    /**
     * What the visitor has already stays as it is, so opening the link twice changes nothing.
     *
     * @return bool|null whether everything is still for sale; null when the cart is gone
     */
    public function open(string $cartId, string $token, string $locale): ?bool
    {
        $lines = $this->carts->get($cartId)?->getLines() ?? [];
        if ($lines === []) {
            return null;
        }
        $complete = true;
        $mine = $this->carts->find($token);
        foreach ($lines as $line) {
            if ($mine?->line($line->getItemId()) === null) {
                $complete = $this->editor->add($token, new WantedItem($line->getProductId(), $line->getItemId(), $line->getUnits(), $line->getTexts()), $locale) === AddedToCart::Added && $complete;
            }
        }

        return $complete;
    }
}
