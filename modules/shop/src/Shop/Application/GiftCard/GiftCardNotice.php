<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNotice;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNoticeProviderInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;

/**
 * Above the summary of the checkout: what the gift card pays, and what is left.
 *
 * @internal
 */
final readonly class GiftCardNotice implements OrderSummaryNoticeProviderInterface
{
    public function __construct(
        private CartGiftCards $cards,
        private CurrentCartInterface $cart,
        private TranslatorInterface $translator,
        private FormLocaleInterface $locale,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    #[\Override]
    public function notices(FormInterface $form, Money $total): iterable
    {
        $card = $form->getKind() === CheckoutFormKind::KEY ? $this->cards->of($this->cart->token()) : null;
        $balance = $card?->getBalance();
        if ($balance === null || $balance->currency !== $total->currency || $total->minor <= 0) {
            return;
        }
        $locale = $this->cart->locale() ?? $this->locale->of($form);
        $pays = min($balance->minor, $total->minor);

        yield OrderSummaryNotice::message($this->translator->trans($pays < $total->minor ? 'yiggle_hive.shop.gift_card.pays_part' : 'yiggle_hive.shop.gift_card.pays_all', [
            '%paid%' => $this->money->format($pays, $total->currency, $locale),
            '%left%' => $this->money->format($total->minor - $pays, $total->currency, $locale),
        ], 'yiggle_hive', $locale));
    }
}
