<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Live;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\HttpClient;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Shipping\ParcelContents;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippedGoods;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Domain\ShippingLabel;
use Yiggle\HiveDhl\Account;
use Yiggle\HiveDhl\Client\DhlClient;
use Yiggle\HiveDhl\Dhl;
use Yiggle\HiveDhl\DhlCheck;
use Yiggle\HiveDhl\Payload;

/**
 * Against the sandbox of DHL itself, which has no real parcels and costs nothing. Runs only with DHL_API_KEY.
 */
final class DhlLiveTest extends TestCase
{
    private Dhl $dhl;

    private DhlCheck $check;

    #[\Override]
    protected function setUp(): void
    {
        $key = getenv('DHL_API_KEY');
        if (! \is_string($key) || $key === '') {
            self::markTestSkipped('Set DHL_API_KEY to a key of the sandbox.');
        }
        $account = Account::of($key, true, '', '', '', [
            'V01PAK' => '01',
            'V53WPAK' => '01',
            'V62KP' => '01',
        ], []);
        self::assertTrue($account->isSandbox);
        $client = new DhlClient(HttpClient::create(), $account);
        $this->dhl = new Dhl($client, new Payload($account, 1000), $account, '910-300-700');
        $this->check = new DhlCheck($client, $account);
    }

    public function testItAnswers(): void
    {
        $result = $this->check->check()[0];
        self::assertSame(CheckStatus::Warning, $result->status, $result->message);
    }

    public function testAParcelInGermanyIsMadeAndCalledOff(): void
    {
        $label = $this->label('V01PAK', self::bonn(), self::berlin());
        $this->dhl->cancel($label->reference);
        // A second time finds nothing.
        $this->dhl->cancel($label->reference);
    }

    public function testASmallParcelIsMade(): void
    {
        $this->dhl->cancel($this->label('V62KP', self::bonn(), self::berlin())->reference);
    }

    public function testAParcelToTheNetherlandsIsMade(): void
    {
        $this->dhl->cancel($this->label('V53WPAK', self::bonn(), new ShippingAddress('Jan Bakker', 'Damrak 1', '1012 LG', 'Amsterdam', 'NL'))->reference);
    }

    public function testACustomerSendsSomethingBack(): void
    {
        try {
            $label = $this->dhl->returnLabel($this->parcel(Dhl::RETOURE, self::berlin(), self::bonn()));
        } catch (ShippingFailed $failed) {
            self::fail($failed->reason());
        }
        self::assertTrue($this->isLabel($label));
    }

    public function testAWrongAddressIsSaidInWords(): void
    {
        try {
            $this->label('V01PAK', self::bonn(), new ShippingAddress('Erika Mustermann', 'Nirgendwo 1', '1', 'Berlin', 'DE'));
            self::fail('DHL took a postal code of one digit.');
        } catch (ShippingFailed $failed) {
            self::assertStringContainsStringIgnoringCase('postal', $failed->reason());
        }
    }

    private function label(string $option, ShippingAddress $from, ShippingAddress $to): ShippingLabel
    {
        try {
            $label = $this->dhl->label($this->parcel($option, $from, $to));
        } catch (ShippingFailed $failed) {
            if ($to->postalCode === '1') {
                throw $failed;
            }
            self::fail($failed->reason());
        }
        self::assertTrue($this->isLabel($label));

        return $label;
    }

    private function isLabel(ShippingLabel $label): bool
    {
        return str_starts_with($label->content, '%PDF') && $label->reference !== '' && $label->trackingNumber === $label->reference;
    }

    private function parcel(string $option, ShippingAddress $from, ShippingAddress $to): Shipment
    {
        return new Shipment('hive-live-test', $option, $from, $to, new ParcelContents('HIVE-TEST-1', 400, [new ShippedGoods('Shirt', 1, 400, new Money(2000, 'EUR'))]));
    }

    private static function bonn(): ShippingAddress
    {
        return new ShippingAddress('Yiggle Hive', 'Sträßchensweg 10', '53113', 'Bonn', 'DE');
    }

    private static function berlin(): ShippingAddress
    {
        return new ShippingAddress('Erika Mustermann', 'Unter den Linden 77', '10117', 'Berlin', 'DE');
    }
}
