<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\GiftCardCode;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;

/**
 * The gift card somebody pays their cart with.
 *
 * @internal
 */
final readonly class CartGiftCards
{
    public function __construct(
        private GiftCardRepositoryInterface $cards,
        private CartRepositoryInterface $carts,
        private ShopFormsInterface $checkouts,
        private FormRepositoryInterface $forms,
        private FormPaymentSettingsRepositoryInterface $payments,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Where there are gift cards and the checkout is paid online, as what the card does not cover is paid there.
     */
    public function areTaken(string $locale): bool
    {
        if (! $this->cards->exist()) {
            return false;
        }
        $id = $this->checkouts->idFor(CheckoutFormKind::KEY, $locale);
        $form = $id === null ? null : $this->forms->findByUuid($id);

        return $form !== null && $this->payments->settingsFor($form)->getPaymentMode() === PaymentMode::Online;
    }

    /**
     * @return bool false when there is nothing on it, or it is no gift card
     */
    public function use(string $cartToken, string $code): bool
    {
        $card = $this->cards->ofCode(GiftCardCode::written($code));
        if ($card === null || ! $card->canPay($this->clock->now())) {
            return false;
        }
        $this->carts->change($cartToken, static fn (Cart $cart) => $cart->payWith($card->getId()));

        return true;
    }

    public function remove(string $cartToken): void
    {
        $this->carts->change($cartToken, static fn (Cart $cart) => $cart->payWith(null));
    }

    /**
     * Null without one, or when it cannot pay any more.
     */
    public function of(?string $cartToken): ?GiftCard
    {
        $id = $this->chosen($cartToken);
        $card = $id === null ? null : $this->cards->get($id);

        return $card?->canPay($this->clock->now()) === true ? $card : null;
    }

    public function chosen(?string $cartToken): ?string
    {
        return $cartToken === null ? null : $this->carts->find($cartToken)?->getGiftCardId();
    }
}
