<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;
use Yiggle\Hive\Shop\Application\Shipping\ParcelContents;
use Yiggle\Hive\Shop\Application\Shipping\ParcelWeight;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShipmentAddresses;
use Yiggle\Hive\Shop\Application\Shipping\ShippedGoods;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\ShippingChoice;

/**
 * A return as a shipping service needs it: from the customer to the shop.
 *
 * @internal
 */
final readonly class ReturnShipment
{
    public function __construct(
        private ShipmentAddresses $addresses,
        private ReturnDestination $destination,
        private ParcelWeight $weight,
        private FormLocaleInterface $locale,
    ) {
    }

    /**
     * @throws FulfilmentNotPossible when an address is not known
     */
    public function of(CustomerReturn $return, ShippingChoice $choice): Shipment
    {
        $goods = $this->goods($return);

        return new Shipment(
            $return->getId(),
            $choice->option,
            $this->addresses->to($return->getOrder()),
            $this->destination->address(),
            new ParcelContents($return->getNumber(), array_sum(array_map(static fn (ShippedGoods $one): int => $one->units * $one->grams, $goods)), $goods),
        );
    }

    /**
     * @return list<ShippedGoods>
     */
    private function goods(CustomerReturn $return): array
    {
        $order = $return->getOrder();
        $units = $return->units();
        $lines = array_filter([...$order->getLines()], static fn (OrderLineInterface $line): bool => isset($units[(int) $line->getId()]));
        $itemIds = array_map(static fn (OrderLineInterface $line): ?string => new GoodsLeft($line, 1)->itemId(), $lines);
        $grams = $this->weight->of(array_values(array_unique(array_filter($itemIds))), $this->locale->of($order->getSubmission()->getForm()));
        $goods = [];
        foreach ($lines as $key => $line) {
            $number = $units[(int) $line->getId()];
            $value = new Money(intdiv($line->getGrossMinor() * $number, max(1, $line->getQuantity())), $order->getCurrency());
            $goods[] = new ShippedGoods($line->getLabel(), $number, $grams[$itemIds[$key] ?? ''] ?? 0, $value, $line->getArticleNumber());
        }

        return $goods;
    }
}
