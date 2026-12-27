<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shop;

use Yiggle\Hive\Shop\Application\Shipping\PickupPoint;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointsInterface;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServiceInterface;
use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * Remembers what it was asked, and refuses when a test wants it to.
 */
final class TestCarrier implements ShippingServiceInterface, PickupPointsInterface
{
    public const string NAME = 'Test carrier';

    /**
     * @var list<Shipment>
     */
    public array $asked = [];

    /**
     * @var list<PickupPointSearch>
     */
    public array $searches = [];

    /**
     * @var list<string>
     */
    public array $cancelled = [];

    public ?string $refusal = null;

    public bool $isDown = false;

    #[\Override]
    public function name(): string
    {
        return self::NAME;
    }

    #[\Override]
    public function options(): array
    {
        return [new ShippingOption('to-the-door', 'To the door'), new ShippingOption('point', 'Pick-up point', true)];
    }

    #[\Override]
    public function label(Shipment $shipment): ShippingLabel
    {
        if ($this->refusal !== null) {
            throw new ShippingFailed(self::NAME, $this->refusal);
        }
        $this->asked[] = $shipment;
        $number = \count($this->asked);

        return new ShippingLabel('label-' . $number, 'a picture', ShippingLabel::PNG, '3S' . $number, 'https://carrier.test/' . $number);
    }

    #[\Override]
    public function cancel(string $reference): void
    {
        $this->cancelled[] = $reference;
    }

    #[\Override]
    public function pickupPoints(string $option, PickupPointSearch $search): array
    {
        if ($this->isDown) {
            throw new ShippingFailed(self::NAME, 'No answer.');
        }
        $this->searches[] = $search;

        return [new PickupPoint('kiosk', 'Kiosk', 'Dam 2', 'Amsterdam', 351), new PickupPoint('station', 'Station', 'Stationsplein 1', 'Amsterdam', 1210)];
    }
}
