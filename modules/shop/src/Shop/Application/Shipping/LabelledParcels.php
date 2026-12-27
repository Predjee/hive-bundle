<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandling;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\ShippingChoice;

/**
 * @internal
 */
final readonly class LabelledParcels implements LabelledParcelsInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private MethodShipping $shipping,
        private ShipmentOfOrder $shipments,
        private OrderHandling $handling,
        private ParcelLabels $labels,
        private LabelPrinterInterface $printer,
    ) {
    }

    #[\Override]
    public function services(array $orderIds): array
    {
        $services = [];
        foreach ($orderIds as $orderId) {
            $service = $this->shipping->serviceOf($this->fulfilments->ofOrder($orderId));
            if ($service !== null) {
                $services[$orderId] = $service->name();
            }
        }

        return $services;
    }

    #[\Override]
    public function send(string $orderId, ?array $units = null, bool $restFollows = true, bool $tellCustomer = true): void
    {
        $fulfilment = $this->fulfilments->ofOrder($orderId) ?? throw FulfilmentNotPossible::alreadyMoved();
        $service = $this->shipping->serviceOf($fulfilment);
        $choice = $this->shipping->choiceOf($fulfilment);
        if ($service === null || $choice === null) {
            throw FulfilmentNotPossible::noService();
        }
        // A label costs money, so one at a time and nothing is announced before it may go.
        $this->fulfilments->exclusively($fulfilment, fn () => $this->labelAndSend($fulfilment, $service, $choice, $units, $restFollows, $tellCustomer));
    }

    /**
     * @param array<int, int>|null $units by the id of the line
     *
     * @throws FulfilmentNotPossible
     */
    private function labelAndSend(Fulfilment $fulfilment, ShippingServiceInterface $service, ShippingChoice $choice, ?array $units, bool $restFollows, bool $tellCustomer): void
    {
        $this->handling->assertMaySend($fulfilment->getSubmissionUuid());
        $shipment = $this->shipments->next($fulfilment, $choice, $units);
        $label = $service->label($shipment);
        try {
            $this->handling->sendParcel($fulfilment->getSubmissionUuid(), $units ?? $this->shipments->everythingLeft($fulfilment->getOrder()), $restFollows, $label->trackingUrl, $tellCustomer);
        } catch (\Throwable $failed) {
            $service->cancel($label->reference);

            throw $failed;
        }
        $this->labels->keep($fulfilment->getOrder(), $service->name(), $label);
    }

    #[\Override]
    public function print(array $orderIds): ?PrintedLabels
    {
        $labels = [];
        foreach ($orderIds as $orderId) {
            $order = $this->fulfilments->ofOrder($orderId)?->getOrder();
            $label = $order === null ? null : $this->labels->last($order);
            if ($label !== null) {
                $labels[] = $label;
            }
        }

        return $labels === [] ? null : $this->printer->print($labels);
    }
}
