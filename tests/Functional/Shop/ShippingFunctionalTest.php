<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Mime\Email;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveriesInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\SentParcel;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Shop\Application\Shipping\ParcelNewsInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Domain\Event\ParcelStateChangedEvent;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\ParcelState;
use Yiggle\Hive\Tests\Kernel\ShippingTestKernel;
use Yiggle\Hive\Tests\Support\Shop\TestCarrier;

final class ShippingFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShippingTestKernel::class;
    }

    public function testAnOrderIsSentWithALabelOfTheService(): void
    {
        $order = $this->paidOrder($this->method('to-the-door'));
        $this->client->request('GET', $this->path($order, 'goods'));
        self::assertSame(TestCarrier::NAME, $this->answer()['service']);

        $this->client->jsonRequest('POST', $this->path($order, 'shipped'), [
            'tellCustomer' => true,
        ]);
        self::assertResponseIsSuccessful();
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertStringContainsString('https://carrier.test/1', (string) $mail->getTextBody());

        $asked = $this->carrier()->asked[0];
        self::assertSame(['to-the-door', 'Jan Bakker', 'Damrak 1', '1012 AB', 'NL', 'jan@example.test'], [$asked->option, $asked->to->name, $asked->to->street, $asked->to->postalCode, $asked->to->country, $asked->to->contact->email]);
        self::assertSame(['Shirts and more', 'Kade 5'], [$asked->from->name, $asked->from->street]);
        self::assertSame([['Classic · S', 2]], array_map(static fn (\Yiggle\Hive\Shop\Application\Shipping\ShippedGoods $goods): array => [$goods->description, $goods->units], $asked->contents->goods));
        self::assertSame(4000, $asked->contents->value()->minor);

        $parcel = $this->parcels($order)[0];
        self::assertSame(['https://carrier.test/1', ParcelState::Announced], [$parcel->trackingUrl, $parcel->state]);
        $this->client->request('GET', '/admin/api/hive/shop/labels?ids=' . $order->getSubmission()->getUuid());
        self::assertSelectorExists('img[src^="data:image/png"]');
    }

    public function testTheCarrierTellsWhereItIs(): void
    {
        $order = $this->sent();
        $events = $this->eventsOf(ParcelStateChangedEvent::class);
        $news = self::getContainer()->get('test.parcel_news');
        self::assertInstanceOf(ParcelNewsInterface::class, $news);

        self::assertTrue($news->tell(TestCarrier::NAME, 'label-1', ParcelState::Delivered, new \DateTimeImmutable('+2 hours')));
        self::assertTrue($news->tell(TestCarrier::NAME, 'label-1', ParcelState::Underway, new \DateTimeImmutable('+1 hour')), 'Old news arrives late.');
        self::assertFalse($news->tell(TestCarrier::NAME, 'other', ParcelState::Delivered, new \DateTimeImmutable('+1 hour')));
        self::assertCount(1, $events);
        self::assertSame(ParcelState::Delivered, $this->parcels($order)[0]->state);
        $detail = $this->detail($order);
        self::assertStringContainsString('Delivered on', $detail);
        self::assertStringContainsString('Shipping label 3S1', $detail);
    }

    public function testARefusalTellsTheEditorWhy(): void
    {
        $order = $this->paidOrder($this->method('to-the-door'));
        $this->carrier()->refusal = 'The postal code does not exist.';

        $this->client->jsonRequest('POST', $this->path($order, 'shipped'), []);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Test carrier gives no label: The postal code does not exist.', (string) $this->client->getResponse()->getContent());
        self::assertSame([], $this->parcels($order));

        $this->client->jsonRequest('POST', '/admin/api/hive/shop/order-batches/handed-over', [
            'ids' => [$order->getSubmission()->getUuid()],
            'labels' => true,
        ]);
        self::assertSame([0, 1], [$this->answer()['done'], $this->answer()['refused']]);
    }

    public function testTheParcelsOfTheDayGetTheirLabelsAtOnce(): void
    {
        $order = $this->paidOrder($this->method('to-the-door'));
        $this->client->jsonRequest('POST', '/admin/api/hive/shop/order-batches/handed-over', [
            'ids' => [$order->getSubmission()->getUuid()],
            'labels' => true,
        ]);
        self::assertSame(1, $this->answer()['done']);
        self::assertCount(1, $this->carrier()->asked);
    }

    public function testAParcelThatIsTakenBackIsCancelled(): void
    {
        $order = $this->sent();
        $handling = self::getContainer()->get(OrderHandlingInterface::class);
        self::assertInstanceOf(OrderHandlingInterface::class, $handling);
        $handling->move($order->getId(), FulfilmentState::Open);

        self::assertSame(['label-1'], $this->carrier()->cancelled);
        self::assertSame([], $this->parcels($order));
    }

    public function testACustomerCollectsItNearHome(): void
    {
        $method = $this->method('point');
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        self::assertSame(['By carrier · Kiosk, Dam 2, Amsterdam – €5.00 · 350 m', 'By carrier · Station, Stationsplein 1, Amsterdam – €5.00 · 1.2 km'], $this->offered());
        self::assertSame(['1012 AB', 'Damrak 1'], [$this->carrier()->searches[0]->postalCode, $this->carrier()->searches[0]->street]);

        $this->order($method->getId());
        self::assertResponseStatusCodeSame(422, 'A point has to be chosen.');
        $this->order($method->getId() . '|kiosk');
        $this->pay('Paid');
        $order = $this->onlyOrder();
        self::assertSame('By carrier · Kiosk, Dam 2, Amsterdam', $this->em->getRepository(Fulfilment::class)->findOneBy([])?->getMethod());

        $this->client->jsonRequest('POST', $this->path($order, 'shipped'), []);
        self::assertResponseIsSuccessful();
        self::assertSame(['point', 'kiosk'], [$this->carrier()->asked[0]->option, $this->carrier()->asked[0]->pickupPoint]);
    }

    public function testNoAnswerOfTheServiceLeavesTheOtherWaysToDeliver(): void
    {
        $this->method('point');
        $this->em->persist($this->plain());
        $this->em->flush();
        $this->carrier()->isDown = true;
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        self::assertSame(['By bike – €5.00'], $this->offered());
    }

    public function testADeliveryMethodChoosesItsService(): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/shop/delivery-methods?locale=en', [
            'name' => 'Pick-up point',
            'shipping' => TestCarrier::NAME . '/point',
            'rates' => [[
                'price' => '4.95',
            ]],
        ]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(TestCarrier::NAME . '/point', $this->answer()['shipping']);
        self::assertTrue($this->em->find(DeliveryMethod::class, $this->answer()['id'])?->getShipping()?->toPickupPoint);

        $this->client->jsonRequest('PUT', '/admin/api/hive/shop/delivery-methods/' . $this->answer()['id'] . '?locale=en', [
            'name' => 'Pick-up point',
            'shipping' => 'by_hand',
        ]);
        self::assertSame('by_hand', $this->answer()['shipping']);
    }

    public function testAnOrderWithoutAServiceIsSentByHand(): void
    {
        $method = $this->plain();
        $this->em->persist($method);
        $this->em->flush();
        $order = $this->paidOrder($method);
        $labels = self::getContainer()->get(LabelledParcelsInterface::class);
        self::assertInstanceOf(LabelledParcelsInterface::class, $labels);

        self::assertSame([], $labels->services([$order->getId()]));
        self::assertNull($labels->print([$order->getId()]));
        $this->client->jsonRequest('POST', $this->path($order, 'shipped'), []);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Practice', new ShippingFailed('Practice', 'x')->parameters()['{service}']);
    }

    private function sent(): Order
    {
        $order = $this->paidOrder($this->method('to-the-door'));
        $this->client->jsonRequest('POST', $this->path($order, 'shipped'), []);
        self::assertResponseIsSuccessful();

        return $order;
    }

    private function method(string $option): DeliveryMethod
    {
        $settings = $this->em->getRepository(ShopSettings::class)->findOneBy([]);
        self::assertInstanceOf(ShopSettings::class, $settings);
        $settings->changeBusiness($settings->business()->withAddress('Shirts and more', 'Kade 5', '3011 AA', 'Rotterdam'));
        $method = $this->plain('By carrier');
        $method->shipWith(new \Yiggle\Hive\Shop\Domain\ShippingChoice(TestCarrier::NAME, $option, $option === 'point'));
        $this->em->persist($method);
        $this->em->flush();

        return $method;
    }

    private function plain(string $name = 'By bike'): DeliveryMethod
    {
        $method = new DeliveryMethod(\Yiggle\Hive\Catalog\Domain\Model\Labels::of([
            'en' => $name,
        ]), \Yiggle\Hive\Shop\Domain\DeliveryWay::Send, 'EUR');
        $method->charge([new \Yiggle\Hive\Shop\Domain\DeliveryRate([], 500)], 'EUR');

        return $method;
    }

    private function paidOrder(DeliveryMethod $method): Order
    {
        $this->checkout();
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        $this->order($method->getId());
        $this->pay('Paid');

        return $this->onlyOrder();
    }

    private function path(Order $order, string $what): string
    {
        return '/admin/api/hive/shop/orders/' . $order->getSubmission()->getUuid() . '/' . $what;
    }

    /**
     * @return array<string, mixed>
     */
    private function answer(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    private function detail(Order $order): string
    {
        $this->client->request('GET', '/admin/api/hive/submissions/' . $order->getSubmission()->getUuid());
        self::assertResponseIsSuccessful();

        return (string) $this->client->getResponse()->getContent();
    }

    private function carrier(): TestCarrier
    {
        $carrier = self::getContainer()->get(TestCarrier::class);
        self::assertInstanceOf(TestCarrier::class, $carrier);

        return $carrier;
    }

    /**
     * @return list<SentParcel>
     */
    private function parcels(Order $order): array
    {
        $this->em->clear();
        $deliveries = self::getContainer()->get(DeliveriesInterface::class);
        self::assertInstanceOf(DeliveriesInterface::class, $deliveries);

        return $deliveries->ofSubmissions([$order->getSubmission()->getUuid()])[$order->getSubmission()->getUuid()]->parcels ?? [];
    }
}
