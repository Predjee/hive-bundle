<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;
use Yiggle\Hive\Shop\Application\Fulfilment\Parcels;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\ShippingChoice;

/**
 * What a shipping service has to know about the next parcel of an order.
 *
 * @internal
 */
final readonly class ShipmentOfOrder
{
    public function __construct(
        private Parcels $parcels,
        private ShipmentAddresses $addresses,
        private ParcelWeight $weight,
        private FormLocaleInterface $locale,
    ) {
    }

    /**
     * @param array<int, int>|null $units by the id of the line, null for everything that is left
     *
     * @throws FulfilmentNotPossible
     */
    public function next(Fulfilment $fulfilment, ShippingChoice $choice, ?array $units): Shipment
    {
        $order = $fulfilment->getOrder();
        $goods = $this->goods($order, $units);
        if ($goods === []) {
            throw FulfilmentNotPossible::emptyParcel();
        }

        return new Shipment(
            self::reference($order, \count($this->parcels->of($order)), $goods),
            $choice->option,
            $this->addresses->from(),
            $this->addresses->to($order),
            new ParcelContents($order->getSubmission()->getReference(), array_sum(array_map(static fn (ShippedGoods $one): int => $one->units * $one->grams, $goods)), $goods),
            $fulfilment->getPickupPoint(),
        );
    }

    /**
     * @return array<int, int> units by the id of the line
     */
    public function everythingLeft(OrderInterface $order): array
    {
        $units = [];
        foreach ($this->parcels->left($order) as $left) {
            $units[$left->id()] = $left->units;
        }

        return $units;
    }

    /**
     * @param array<int, int>|null $units
     *
     * @return list<ShippedGoods>
     */
    private function goods(OrderInterface $order, ?array $units): array
    {
        $left = $this->parcels->left($order);
        $itemIds = array_map(static fn (GoodsLeft $one): ?string => $one->itemId(), $left);
        $grams = $this->weight->of(array_values(array_unique(array_filter($itemIds))), $this->locale->of($order->getSubmission()->getForm()));
        $goods = [];
        foreach ($left as $position => $one) {
            $going = $units === null ? $one->units : max(0, min($one->units, $units[$one->id()] ?? 0));
            if ($going > 0) {
                $value = new Money(intdiv($one->line->getGrossMinor() * $going, max(1, $one->line->getQuantity())), $order->getCurrency());
                $goods[] = new ShippedGoods($one->line->getLabel(), $going, $grams[$itemIds[$position] ?? ''] ?? 0, $value, $one->line->getArticleNumber());
            }
        }

        return $goods;
    }

    /**
     * @param list<ShippedGoods> $goods
     */
    private static function reference(OrderInterface $order, int $sent, array $goods): string
    {
        return $order->getId() . '-' . ($sent + 1) . '-' . hash('crc32b', serialize(array_map(static fn (ShippedGoods $one): array => [$one->description, $one->units], $goods)));
    }
}
