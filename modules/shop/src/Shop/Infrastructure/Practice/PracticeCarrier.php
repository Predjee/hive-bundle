<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Practice;

use Yiggle\Hive\Shop\Application\Shipping\PickupPoint;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointsInterface;
use Yiggle\Hive\Shop\Application\Shipping\ReturnLabelsInterface;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServiceInterface;
use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * A carrier that sends nothing, to see how labels, tracking and pick-up points work before there is a contract with a real one.
 *
 * @internal
 */
final readonly class PracticeCarrier implements ShippingServiceInterface, PickupPointsInterface, ReturnLabelsInterface
{
    public const string NAME = 'Practice carrier';

    public const string HOME = 'home';

    public const string PICKUP_POINT = 'pickup_point';

    public const string BACK = 'back';

    private const array POINTS = [
        '1' => ['Corner Shop', 1, 200],
        '2' => ['Station Lockers', 14, 650],
        '3' => ['The Book Room', 27, 1200],
    ];

    #[\Override]
    public function name(): string
    {
        return self::NAME;
    }

    #[\Override]
    public function options(): array
    {
        return [new ShippingOption(self::HOME, 'To the door'), new ShippingOption(self::PICKUP_POINT, 'Pick-up point', true)];
    }

    #[\Override]
    public function label(Shipment $shipment): ShippingLabel
    {
        $number = 'PR' . strtoupper(substr(hash('sha256', $shipment->reference), 0, 10));

        return new ShippingLabel($shipment->reference, self::drawing($shipment, $number), 'image/svg+xml', $number, 'https://example.com/track/' . $number);
    }

    #[\Override]
    public function cancel(string $reference): void
    {
    }

    #[\Override]
    public function pickupPoints(string $option, PickupPointSearch $search): array
    {
        return \array_slice(array_map(static fn (int|string $id, array $point): PickupPoint => new PickupPoint((string) $id, $point[0], trim('High Street ' . $point[1]), $search->city ?? $search->postalCode, $point[2]), array_keys(self::POINTS), self::POINTS), 0, $search->limit);
    }

    #[\Override]
    public function returnOptions(): array
    {
        return [new ShippingOption(self::BACK, 'Back to the shop')];
    }

    #[\Override]
    public function returnLabel(Shipment $shipment): ShippingLabel
    {
        return $this->label($shipment);
    }

    #[\Override]
    public function cancelReturn(string $reference): void
    {
    }

    private static function drawing(Shipment $shipment, string $number): string
    {
        $to = $shipment->to;
        $lines = array_filter([$to->contact->company, $to->name, $to->street, $to->postalCode . ' ' . $to->city, $to->country]);
        $text = '';
        foreach (array_values($lines) as $position => $line) {
            $text .= \sprintf('<text x="30" y="%d" font-size="22"%s>%s</text>', 250 + $position * 32, $position === 0 ? ' font-weight="700"' : '', htmlspecialchars($line, \ENT_XML1));
        }
        $bars = '';
        foreach (str_split(hash('md5', $number)) as $position => $digit) {
            $bars .= \sprintf('<rect x="%d" y="440" width="%d" height="90"/>', 30 + $position * 11, 2 + hexdec($digit) % 7);
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 600" font-family="Arial, sans-serif"><rect width="400" height="600" fill="#fff"/><rect x="10" y="10" width="380" height="580" fill="none" stroke="#000" stroke-width="3"/>'
            . '<text x="30" y="60" font-size="26" font-weight="700">PRACTICE LABEL</text><text x="30" y="90" font-size="16">No carrier takes this parcel</text>'
            . \sprintf('<text x="30" y="140" font-size="14">%s, %s</text><text x="30" y="165" font-size="14">%s · %s kg</text><line x1="10" x2="390" y1="200" y2="200" stroke="#000" stroke-width="3"/>', htmlspecialchars($shipment->from->name, \ENT_XML1), htmlspecialchars($shipment->from->city, \ENT_XML1), htmlspecialchars($shipment->contents->orderNumber, \ENT_XML1), number_format($shipment->contents->grams / 1000, 2, '.', ''))
            . $text . $bars . \sprintf('<text x="30" y="565" font-size="20">%s</text></svg>', $number);
    }
}
