<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Application\PaymentMethodAnswer;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;

/**
 * Puts the gift card of the cart with the order. One that cannot pay any more leaves the cart and stops the order, so nobody pays more than they saw.
 *
 * @internal
 */
final readonly class GiftCardProcessor implements SubmittedDataProcessorInterface
{
    public function __construct(
        private CartGiftCards $cards,
        private CurrentCartInterface $cart,
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        $token = $form->getKind() === CheckoutFormKind::KEY ? $this->cart->token() : null;
        $step = array_key_last($submittedData);
        if ($step === null || $token === null || $this->cards->chosen($token) === null) {
            return $submittedData;
        }
        $card = $this->cards->of($token);
        if ($card === null) {
            $this->cards->remove($token);
            throw new SubmittedDataRejected('yiggle_hive.shop.gift_card.gone');
        }
        if (PaymentMethodAnswer::in($submittedData) === OrderPaymentMethod::Offline) {
            throw new SubmittedDataRejected('yiggle_hive.shop.gift_card.online_only');
        }
        $submittedData[$step][GiftCardPayments::FIELD] = $card->getId();

        return $submittedData;
    }
}
