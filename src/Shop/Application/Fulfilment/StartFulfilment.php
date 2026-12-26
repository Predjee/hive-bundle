<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderPlacedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Shop\Application\Delivery\ChosenDelivery;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;

/**
 * An order with goods is something to do from the moment it is placed; the list of orders waits for the payment.
 *
 * @internal
 */
final readonly class StartFulfilment
{
    public function __construct(
        private OrderedGoods $goods,
        private ChosenDelivery $delivery,
        private FulfilmentRepositoryInterface $fulfilments,
        private FormLocaleInterface $locale,
    ) {
    }

    #[AsEventListener]
    public function placed(OrderPlacedEvent $event): void
    {
        $order = $event->order;
        if (! $this->goods->areIn($order)) {
            return;
        }
        $submission = $order->getSubmission();
        $form = $submission->getForm();
        $method = $this->delivery->in($form, $submission->getData());
        $this->fulfilments->save(new Fulfilment(
            Order::of($order),
            $submission->getUuid(),
            $method?->getWay() ?? DeliveryWay::Send,
            $method?->getNames()->shownIn($this->locale->of($form)),
            $method?->isBeforePayment() ?? false,
        ));
    }
}
