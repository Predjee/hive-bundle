<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderPlacedEvent;
use Yiggle\Hive\Shop\Application\Delivery\ChosenDelivery;
use Yiggle\Hive\Shop\Application\Delivery\PickupPointChoices;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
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
        private ShippingServices $services,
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
        $choice = ChosenDelivery::choiceIn($form, $submission->getData());
        $method = $this->delivery->in($form, $submission->getData());
        $fulfilment = new Fulfilment(
            $order,
            $submission->getUuid(),
            $method?->getWay() ?? DeliveryWay::Send,
            $method === null ? null : $this->nameOf($method, $choice?->pickupPoint, $this->locale->of($form)),
            $method?->isBeforePayment() ?? false,
        );
        $fulfilment->goBy($method?->getId(), $choice?->pickupPoint);
        $this->fulfilments->save($fulfilment);
    }

    /**
     * With the pick-up point, as the customer chose it.
     */
    private function nameOf(DeliveryMethod $method, ?string $pickupPoint, string $locale): string
    {
        $name = $method->getNames()->shownIn($locale);
        $shipping = $method->getShipping();
        $point = $pickupPoint === null || $shipping === null ? null : $this->services->pickupPoint($shipping, $pickupPoint);

        return $point === null ? $name : PickupPointChoices::label($name, $point);
    }
}
