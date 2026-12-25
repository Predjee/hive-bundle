<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Application\PaymentMethodChoice;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\TransferOffer;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveryWebhookSection;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * Orders that are not paid when they are placed, and which of them the shop already gets ready.
 */
final class PayLaterFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testAConsumerPaysWhenCollectingAndTheOrderIsToDoAtOnce(): void
    {
        $this->checkout($this->online()->withTransfer(new TransferOffer(true, true)));
        $this->placeWith($this->pickUp(true), OrderPaymentMethod::Offline);

        $order = $this->onlyOrder();
        self::assertSame([OrderState::Placed, OrderPaymentMethod::Offline], [$order->getState(), $order->getPaymentMethod()]);
        self::assertSame([], $this->cartOf()->getLines());
        self::assertSame([1, 1], [$this->counts()['to_do'], $this->counts()['unpaid']]);
        self::assertTrue($this->row()['mayGoOut']);
        $section = self::getContainer()->get('test.delivery_webhook_section');
        self::assertInstanceOf(DeliveryWebhookSection::class, $section);
        self::assertSame(['pick_up', 'open', 'Damrak 1'], array_values(array_intersect_key((array) $section->sections($order->getSubmission())['delivery'], array_flip(['way', 'state', 'street']))));
        $export = $this->export();
        self::assertStringContainsString('"1 × Classic · S TS-0";Collect;"To get ready"', $export);
        self::assertStringContainsString('Jan;Bakker;jan@example.test;;"Damrak 1";"1012 AB";Amsterdam;No;', $export, 'The billing address stays beside the delivery address that has the same labels.');
    }

    public function testWithoutThatAnOrderByTransferWaitsForItsMoney(): void
    {
        $this->checkout($this->online()->withTransfer(new TransferOffer(true, true)));
        $this->placeWith($this->pickUp(false), OrderPaymentMethod::Offline);

        self::assertSame([0, 1], [$this->counts()['to_do'], $this->counts()['unpaid']]);
        self::assertFalse($this->row()['mayGoOut']);
    }

    public function testAnOrderPaidOnlineAlwaysWaitsForItsPayment(): void
    {
        $this->checkout($this->online());
        $this->placeWith($this->pickUp(true), null);
        self::assertSame(0, $this->counts()['to_do']);

        $this->pay('Paid');
        self::assertSame(1, $this->counts()['to_do']);
    }

    public function testAnOrderThatCostsNothingIsToDoAtOnce(): void
    {
        $this->checkout($this->online()->withDiscountCodesEnabled(true));
        $this->em->persist(new DiscountCode()->changeCode('FREE100')->changeValue(100));
        $this->em->flush();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->step('order', '[finish]', [
            'terms' => '1',
            'fw:discount_code' => 'FREE100',
        ]);

        self::assertSame(0, $this->onlyOrder()->getTotal()->minor);
        self::assertSame([1, 0], [$this->counts()['to_do'], $this->counts()['unpaid']]);
    }

    private function online(): PaymentSettings
    {
        return new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS);
    }

    private function pickUp(bool $beforePayment): string
    {
        $method = new DeliveryMethod(Labels::of([
            'en' => 'Collect',
        ]), DeliveryWay::PickUp, 'EUR');
        $method->startBeforePayment($beforePayment);
        $this->em->persist($method);
        $this->em->flush();

        return $method->getId();
    }

    private function placeWith(string $delivery, ?OrderPaymentMethod $payment): void
    {
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->step('order', '[finish]', [
            'terms' => '1',
            'delivery' => $delivery,
        ] + ($payment === null ? [] : [
            PaymentMethodChoice::FIELD => $payment->value,
        ]));
        self::assertResponseRedirects();
        $this->payUrl = (string) $this->client->getResponse()->headers->get('Location');
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return array_column($this->list()['counts'], 'count', 'key');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(): array
    {
        return $this->list()['_embedded']['hive_shop_orders'][0];
    }

    /**
     * @return array{_embedded: array{hive_shop_orders: list<array<string, mixed>>}, counts: list<array{key: string, count: int}>}
     */
    private function list(): array
    {
        $this->client->request('GET', '/admin/api/hive/shop/orders?chip=all');
        self::assertResponseIsSuccessful();
        /** @var array{_embedded: array{hive_shop_orders: list<array<string, mixed>>}, counts: list<array{key: string, count: int}>} */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function export(): string
    {
        $this->client->request('GET', '/admin/api/hive/forms/checkout/submissions.csv');
        self::assertResponseIsSuccessful();

        return $this->client->getInternalResponse()->getContent();
    }
}
