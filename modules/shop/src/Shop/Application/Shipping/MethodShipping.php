<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;
use Yiggle\Hive\Shop\Domain\ShippingChoice;

/**
 * Which shipping service an order goes with. It follows the delivery method as it is now, so orders that wait can use a service that was
 * connected later.
 *
 * @internal
 */
final readonly class MethodShipping
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $methods,
        private ShippingServices $services,
    ) {
    }

    /**
     * Null when somebody makes the label by hand.
     */
    public function serviceOf(?Fulfilment $fulfilment): ?ShippingServiceInterface
    {
        $choice = $fulfilment === null ? null : $this->choiceOf($fulfilment);

        return $choice === null ? null : $this->services->named($choice->service);
    }

    public function choiceOf(Fulfilment $fulfilment): ?ShippingChoice
    {
        $choice = $fulfilment->getMethodId() === null ? null : $this->methods->get($fulfilment->getMethodId())?->getShipping();

        // Placed before the method went to a pick-up point: nobody chose one.
        return $choice?->toPickupPoint === true && $fulfilment->getPickupPoint() === null ? null : $choice;
    }
}
