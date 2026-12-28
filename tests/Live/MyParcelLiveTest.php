<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Live;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\HttpClient;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Shipping\ParcelContents;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippedGoods;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveMyParcel\Client\MyParcelClient;
use Yiggle\HiveMyParcel\MyParcel;
use Yiggle\HiveMyParcel\MyParcelCheck;
use Yiggle\HiveMyParcel\Payload;
use Yiggle\HiveMyParcel\PickupLocations;
use Yiggle\HiveMyParcel\ShippingCode;

/**
 * Against MyParcel itself, which has no test environment. So it asks for no label: what it makes stays a concept, which costs nothing, and is removed again.
 * Runs only with MYPARCEL_API_KEY.
 */
final class MyParcelLiveTest extends TestCase
{
    private const int CONCEPT = 1;

    private MyParcelClient $client;

    /**
     * @var list<string>
     */
    private array $made = [];

    #[\Override]
    protected function setUp(): void
    {
        $key = getenv('MYPARCEL_API_KEY');
        if (! \is_string($key) || $key === '') {
            self::markTestSkipped('Set MYPARCEL_API_KEY.');
        }
        $this->client = new MyParcelClient(HttpClient::create(), $key);
    }

    #[\Override]
    protected function tearDown(): void
    {
        foreach ($this->made as $id) {
            $this->client->remove($id);
        }
    }

    public function testItAnswers(): void
    {
        $result = new MyParcelCheck($this->client)->check()[0];
        self::assertSame(CheckStatus::Ok, $result->status, $result->message);
    }

    public function testAParcelIsAConceptAndIsRemoved(): void
    {
        foreach (['postnl:parcel', 'postnl:signed', 'postnl:mailbox'] as $option) {
            $id = $this->concept($option);
            self::assertSame(self::CONCEPT, $this->statusOf($id), $option);
            $this->client->remove($id);
            self::assertNotSame(self::CONCEPT, $this->statusOf($id), $option . ' is still there.');
        }
    }

    public function testAParcelToAPickupPointIsMade(): void
    {
        $locations = new PickupLocations($this->client);
        $points = new MyParcel($this->client, new Payload(1000), $locations, ['postnl'])->pickupPoints('postnl:pickup', new PickupPointSearch('NL', '1012 LG', 'Damrak 1', 'Amsterdam'));
        self::assertNotSame([], $points);
        self::assertNotSame('', $points[0]->name);

        $code = ShippingCode::of('postnl:pickup');
        $id = $this->concept('postnl:pickup', $locations->details($points[0]->id, $code->carrier, 'NL', '1012 LG', 'Damrak 1', 20));
        self::assertSame(self::CONCEPT, $this->statusOf($id));
    }

    public function testAWrongAddressIsSaidInWords(): void
    {
        try {
            $this->concept('postnl:parcel', postalCode: 'nowhere');
            self::fail('MyParcel took a postal code that is none.');
        } catch (ShippingFailed $failed) {
            self::assertStringNotContainsString('it answers with status', $failed->reason());
            self::assertStringNotContainsString('API key', $failed->reason());
        }
    }

    /**
     * @param array<string, string>|null $point
     *
     * @throws ShippingFailed
     */
    private function concept(string $option, ?array $point = null, string $postalCode = '1012 LG'): string
    {
        $shipment = new Shipment(
            'hive-live-test',
            $option,
            new ShippingAddress('Yiggle Hive', 'Kade 5', '3011 AA', 'Rotterdam', 'NL'),
            new ShippingAddress('Hive Test', 'Damrak 1', $postalCode, 'Amsterdam', 'NL'),
            new ParcelContents('HIVE-TEST', 400, [new ShippedGoods('Shirt', 1, 400, new Money(2000, 'EUR'))]),
        );
        $id = $this->client->announce(new Payload(1000)->of($shipment, ShippingCode::of($option), $point));
        $this->made[] = $id;

        return $id;
    }

    /**
     * Null when it is gone.
     */
    private function statusOf(string $id): ?int
    {
        try {
            $shipments = $this->client->get('shipments/' . $id)['shipments'] ?? null;
        } catch (ShippingFailed) {
            return null;
        }
        $status = \is_array($shipments) && \is_array($shipments[0] ?? null) ? $shipments[0]['status'] ?? null : null;

        return \is_int($status) ? $status : null;
    }
}
