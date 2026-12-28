<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Picking;

use Symfony\Component\Mime\Email;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Picking\Application\Cleanup\CleanUpPicking;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\Model\ShelfPlace;
use Yiggle\Hive\Picking\Infrastructure\Scheduler\CleanUpPickingHandler;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveriesInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingCheck;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\ShippingChoice;
use Yiggle\Hive\Shop\Infrastructure\Practice\PracticeCarrier;
use Yiggle\Hive\Tests\Functional\Shop\OrdersThroughTheCheckout;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\PickingTestKernel;
use Yiggle\Hive\Tests\Support\Shared\QueryCounter;

final class PickingFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string URL = '/admin/api/hive/picking';

    #[\Override]
    protected static function getKernelClass(): string
    {
        return PickingTestKernel::class;
    }

    public function testABusyDayAsksTheDatabaseNoMoreThanAQuietOne(): void
    {
        $this->checkout();
        $questions = function (): int {
            $this->em->clear();
            QueryCounter::reset();
            $this->get('');

            return QueryCounter::count();
        };
        $this->paidOrder(1);
        $quiet = $questions();
        foreach ([2, 1, 3, 1] as $units) {
            $this->paidOrder($units);
        }
        self::assertSame($quiet, $questions());
        self::assertCount(5, $this->get('')['waiting']);
    }

    public function testTwoOrdersArePickedTogetherAndSent(): void
    {
        $this->checkout();
        $orders = [$this->paidOrder(2), $this->paidOrder(1)];
        $this->em->persist(new ShelfPlace($this->shirt->getId(), $this->shirt->getId(), 'B-02'));
        $this->em->flush();

        $overview = $this->get('');
        self::assertSame(10, $overview['perRound']);
        self::assertSame(array_map(self::id(...), $orders), array_column($overview['waiting'], 'id'));
        self::assertSame(['2 × Classic · S'], $overview['waiting'][0]['goods']);

        $id = $this->start($orders);
        self::assertSame([], $this->get('')['waiting']);
        self::assertSame([[2, 3, 0]], array_map(static fn (array $round): array => [$round['orders'], $round['units'], $round['picked']], $this->get('')['rounds']));
        $this->client->jsonRequest('POST', self::URL, [
            'orders' => [self::id($orders[0])],
        ]);
        self::assertResponseStatusCodeSame(422);

        $round = $this->get('/' . $id);
        self::assertCount(1, $round['products']);
        self::assertSame(['B-02', 'TS-0', 3, [[1, 2], [2, 1]]], [$round['products'][0]['place'], $round['products'][0]['number'], $round['products'][0]['units'], array_map(static fn (array $box): array => [$box['box'], $box['units']], $round['products'][0]['boxes'])]);

        // Only two on the shelf: the first box is filled, the second waits.
        $round = $this->pick($id, $round['products'][0]['key'], 2, true);
        self::assertSame([[true, true], [true, false]], array_map(static fn (array $order): array => [$order['picked'], $order['complete']], $round['orders']));

        $round = $this->pack($id, $orders[0], [
            'trackingUrl' => 'https://post.test/1',
        ]);
        self::assertSame([2], array_column($round['orders'], 'box'));
        self::assertSame(FulfilmentState::Sent, $this->state($orders[0]));
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertStringContainsString('https://post.test/1', (string) $mail->getTextBody());

        $this->pack($id, $orders[1]);
        self::assertResponseStatusCodeSame(422);
        $round = $this->json('DELETE', '/' . $id . '/orders/' . self::id($orders[1]));
        self::assertTrue($round['finished']);
        self::assertSame([true], array_column($this->get('')['waiting'], 'short'));
        self::assertSame([], $this->get('')['rounds']);
    }

    public function testWhatIsThereGoesAndTheRestWaits(): void
    {
        $this->checkout();
        $order = $this->paidOrder(3);
        $id = $this->start([$order]);
        $key = $this->get('/' . $id)['products'][0]['key'];

        $this->pack($id, $order);
        self::assertResponseStatusCodeSame(422);
        $this->pick($id, $key, 1);
        $this->pack($id, $order);
        self::assertResponseStatusCodeSame(422);
        $this->pick($id, $key, 2, true);
        self::assertTrue($this->pack($id, $order)['finished']);
        self::assertSame(FulfilmentState::Open, $this->state($order));
        self::assertSame([1], array_column($this->get('')['waiting'], 'units'));

        $id = $this->start([$order]);
        $this->pick($id, $key, 1);
        $this->pack($id, $order, [
            'tellCustomer' => false,
        ]);
        self::assertSame(FulfilmentState::Sent, $this->state($order));
    }

    public function testAnOrderToCollectStandsReady(): void
    {
        $this->checkout();
        $order = $this->paidOrder(2);
        $this->em->createQuery('UPDATE ' . Fulfilment::class . ' f SET f.way = :way')->execute([
            'way' => DeliveryWay::PickUp->value,
        ]);
        $id = $this->start([$order]);
        $round = $this->get('/' . $id);
        self::assertTrue($round['orders'][0]['pickedUp']);

        $this->pick($id, $round['products'][0]['key'], 1, true);
        $this->pack($id, $order);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('in one go', (string) $this->client->getResponse()->getContent());
        self::assertCount(1, $this->get('/' . $id)['orders'], 'A refused box stays in the round.');

        $this->pick($id, $round['products'][0]['key'], 2);
        $this->pack($id, $order);
        self::assertSame(FulfilmentState::Ready, $this->state($order));
    }

    public function testABoxGetsItsLabelFromTheShippingService(): void
    {
        $settings = $this->em->getRepository(ShopSettings::class)->findOneBy([]);
        self::assertInstanceOf(ShopSettings::class, $settings);
        $method = new DeliveryMethod(Labels::of([
            'en' => 'Post',
        ]), DeliveryWay::Send, 'EUR');
        $method->charge([new DeliveryRate([], 500)], 'EUR');
        $method->shipWith(new ShippingChoice(PracticeCarrier::NAME, PracticeCarrier::HOME));
        $this->em->persist($method);
        $this->em->flush();
        self::assertSame(['practice carrier is on', 'address of your business'], array_map(static fn (CheckResult $result): string => str_contains($result->message, 'practice carrier is on') ? 'practice carrier is on' : 'address of your business', $this->shippingCheck()));

        $this->checkout();
        $order = $this->paidOrder(2, $method->getId());
        $id = $this->start([$order]);
        $round = $this->get('/' . $id);
        self::assertSame(PracticeCarrier::NAME, $round['orders'][0]['service']);
        $this->pick($id, $round['products'][0]['key'], 1, true);
        $this->pack($id, $order, [
            'label' => true,
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Fill in the address of your business first', (string) $this->client->getResponse()->getContent());

        $settings = $this->em->getRepository(ShopSettings::class)->findOneBy([]);
        self::assertInstanceOf(ShopSettings::class, $settings);
        $settings->changeBusiness($settings->business()->withAddress('Shirts', 'Kade 5', '3011 AA', 'Rotterdam'));
        $this->em->flush();
        self::assertCount(1, $this->shippingCheck());
        $round = $this->pack($id, $order, [
            'label' => true,
        ]);
        self::assertTrue($round['finished']);
        self::assertSame(FulfilmentState::Open, $this->state($order));
        $this->client->request('GET', self::URL . '/' . $id . '/labels/' . self::id($order));
        self::assertSelectorExists('img[src^="data:image/svg+xml"]');
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->client->request('GET', self::URL . '/' . $id . '/labels/other');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAnOrderThatWasSentElsewhereIsNotNeededAnyMore(): void
    {
        $this->checkout();
        $order = $this->paidOrder(1);
        $id = $this->start([$order]);
        $handling = self::getContainer()->get(OrderHandlingInterface::class);
        self::assertInstanceOf(OrderHandlingInterface::class, $handling);
        $handling->move($order->getId(), FulfilmentState::Sent, tellCustomer: false);

        self::assertSame([true], array_column($this->get('/' . $id)['orders'], 'ended'));
    }

    public function testTheListAndThePackingSlipsArePrinted(): void
    {
        $this->expectLoggedErrors('/NotFoundHttpException/', '/No pick round/');
        $this->checkout();
        $order = $this->paidOrder(2);
        $id = $this->start([$order]);

        $this->client->request('GET', self::URL . '/' . $id . '/list');
        self::assertSelectorTextContains('tbody', 'Box 1: 2');
        $this->client->request('GET', self::URL . '/' . $id . '/packing-slips?order=' . self::id($order));
        self::assertSelectorTextContains('address', 'Damrak 1');
        $this->client->request('GET', self::URL . '/' . $id . '/packing-slips?order=other');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', self::URL . '/unknown');
        self::assertResponseStatusCodeSame(404);
    }

    public function testThePackingSlipSaysWhatIsInTheBoxAndTheOrderWhatWasMissing(): void
    {
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->checkout();
        $order = $this->paidOrder(3);
        $id = $this->start([$order]);
        $slip = self::URL . '/' . $id . '/packing-slips?order=' . self::id($order);
        $this->client->request('GET', $slip);
        self::assertSelectorTextContains('tbody td', '3');
        self::assertSelectorTextNotContains('section', 'Comes later');

        $key = $this->get('/' . $id)['products'][0]['key'];
        $this->pick($id, $key, 2, true);
        $this->client->request('GET', $slip);
        self::assertSelectorTextContains('tbody td', '2');
        self::assertSelectorTextContains('section', 'Comes later: 1 × Classic · S');
        $this->pick($id, $key, 0, true);
        $this->client->request('GET', $slip);
        self::assertResponseStatusCodeSame(404, 'There is no box to put it in.');

        $this->pick($id, $key, 2, true);
        $this->pack($id, $order);
        $detail = $this->detail($order);
        self::assertStringContainsString('Not on the shelf when this order was picked: 1 × Classic · S', $detail);
        self::assertStringContainsString('"isRest":true', $detail);
        $this->client->request('GET', '/admin/api/hive/shop/orders?chip=to_do');
        self::assertStringContainsString('"fulfilmentKey":"send_partly"', (string) $this->client->getResponse()->getContent());

        $next = $this->start([$order]);
        $this->pick($next, $this->get('/' . $next)['products'][0]['key'], 1);
        $this->pack($next, $order);
        self::assertStringNotContainsString('Not on the shelf', $this->detail($order));
    }

    public function testOldRoundsAndPlacesOfRemovedProductsGo(): void
    {
        $this->checkout();
        $order = $this->paidOrder(1);
        $id = $this->start([$order]);
        $this->json('DELETE', '/' . $id . '/orders/' . self::id($order));
        $this->em->persist(new ShelfPlace('gone', 'gone', 'A-01'));
        $this->em->persist(new ShelfPlace($this->small, $this->shirt->getId(), 'B-02'));
        $this->em->flush();
        $this->em->createQuery('UPDATE ' . PickRound::class . ' round SET round.finishedAt = :old')->execute([
            'old' => new \DateTimeImmutable('-1 year'),
        ]);

        $cleanUp = self::getContainer()->get(CleanUpPickingHandler::class);
        self::assertInstanceOf(CleanUpPickingHandler::class, $cleanUp);
        $cleanUp(new CleanUpPicking());
        $this->em->clear();
        self::assertSame([], $this->em->getRepository(PickRound::class)->findAll());
        self::assertSame([$this->small], array_map(static fn (ShelfPlace $place): string => $place->getItemId(), $this->em->getRepository(ShelfPlace::class)->findAll()));
    }

    /**
     * @return list<CheckResult>
     */
    private function shippingCheck(): array
    {
        $check = self::getContainer()->get('test.shipping_check');
        self::assertInstanceOf(ShippingCheck::class, $check);

        return $check->check();
    }

    /**
     * @param list<Order> $orders
     */
    private function start(array $orders): string
    {
        $id = $this->json('POST', '', [
            'orders' => array_map(self::id(...), $orders),
        ])['id'];
        self::assertResponseStatusCodeSame(201);

        return $id;
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $path): array
    {
        return $this->json('GET', $path);
    }

    /**
     * @return array<string, mixed>
     */
    private function pick(string $id, string $product, int $units, bool $noMore = false): array
    {
        return $this->json('POST', '/' . $id . '/picked', [
            'product' => $product,
            'units' => $units,
            'noMore' => $noMore,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function pack(string $id, Order $order, array $data = []): array
    {
        return $this->json('POST', '/' . $id . '/orders/' . self::id($order) . '/packed', $data);
    }

    /**
     * As picking knows an order of our shop.
     */
    private static function id(Order $order): string
    {
        return 'shop:' . $order->getId();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function json(string $method, string $path, array $data = []): array
    {
        $this->em->clear();
        $this->client->jsonRequest($method, self::URL . $path, $data);

        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    private function detail(Order $order): string
    {
        $this->em->clear();
        $this->client->request('GET', '/admin/api/hive/submissions/' . $order->getSubmission()->getUuid());

        return (string) json_encode(json_decode((string) $this->client->getResponse()->getContent(), true), \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }

    private function state(Order $order): ?FulfilmentState
    {
        $this->em->clear();
        $deliveries = self::getContainer()->get(DeliveriesInterface::class);
        self::assertInstanceOf(DeliveriesInterface::class, $deliveries);
        $uuid = $order->getSubmission()->getUuid();

        return ($deliveries->ofSubmissions([$uuid])[$uuid] ?? null)?->state;
    }
}
