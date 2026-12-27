<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPlacedEvent;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * Empties the cart once its order is paid, or placed to be paid later. Until then the products stay, so a visitor whose
 * payment fails does not start over.
 *
 * @internal
 */
final readonly class OrderedCart
{
    public function __construct(
        private CartRepositoryInterface $carts,
        private CurrentCartInterface $current,
        private ClockInterface $clock,
    ) {
    }

    #[AsEventListener]
    public function placed(OrderPlacedEvent $event): void
    {
        $order = $event->order;
        $token = $this->current->token();
        if ($token === null || $order->getSubmission()->getForm()->getKind() !== CheckoutFormKind::KEY) {
            return;
        }
        $settled = $order->getPaymentMethod() === OrderPaymentMethod::Offline || $order->getTotal()->minor === 0;
        $this->carts->change($token, function (Cart $cart) use ($order, $settled): void {
            $cart->order($order->getSubmission()->getUuid(), $this->clock->now());
            if ($settled) {
                $cart->settle();
            }
        });
    }

    #[AsEventListener]
    public function paid(OrderPaidEvent $event): void
    {
        $this->carts->settle($event->order->getSubmission()->getUuid());
    }
}
