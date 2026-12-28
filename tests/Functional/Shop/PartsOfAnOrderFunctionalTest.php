<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveriesInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentState;

final class PartsOfAnOrderFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testEveryParcelHasItsOwnContentsLinkAndMail(): void
    {
        $order = $this->paidOrder(3);
        $line = [...$order->getLines()][0]->getId();
        self::assertSame([[$line, 3]], array_map(static fn (array $goods): array => [$goods['id'], $goods['units']], $this->goods($order)));

        $this->send($order, [
            'units' => [
                $line => 1,
            ],
            'trackingUrl' => 'https://post.test/1',
            'tellCustomer' => true,
        ]);
        self::assertStringContainsString('The rest stays to do', (string) $this->client->getResponse()->getContent());
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        $text = (string) $mail->getTextBody();
        self::assertStringContainsString("In this parcel:\n- Classic · S", $text);
        self::assertStringContainsString("Still to come:\n- 2 × Classic · S", $text);
        self::assertStringContainsString('https://post.test/1', $text);
        self::assertSame([FulfilmentState::Open, 1], $this->state($order));

        $this->send($order, [
            'units' => [
                $line => 0,
            ],
        ]);
        self::assertResponseStatusCodeSame(422);

        $this->send($order, []);
        self::assertSame([FulfilmentState::Sent, 2], $this->state($order));
        self::assertSame([], $this->goods($order));

        $this->move($order, 'open');
        self::assertSame([FulfilmentState::Open, 1], $this->state($order));
        $this->move($order, 'open');
        self::assertSame([FulfilmentState::Open, 0], $this->state($order));
        $this->move($order, 'open');
        self::assertResponseStatusCodeSame(422);
    }

    public function testWhatIsNotSentAnyMoreFinishesTheOrder(): void
    {
        $order = $this->paidOrder(2);
        $this->send($order, [
            'units' => [
                [...$order->getLines()][0]->getId() => 1,
            ],
            'restFollows' => false,
        ]);
        self::assertSame([FulfilmentState::Sent, 1], $this->state($order));
    }

    public function testWhatIsPaidBackIsNotSent(): void
    {
        $order = $this->paidOrder(3);
        $line = [...$order->getLines()][0]->getId();
        $reference = $order->getSubmission()->getReference();
        $this->refundOne($order);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertStringContainsString('refunded money for order ' . $reference, (string) $mail->getTextBody());
        self::assertStringContainsString('You get back: €20.00', (string) $mail->getTextBody());
        self::assertSame([[$line, 2]], array_map(static fn (array $goods): array => [$goods['id'], $goods['units']], $this->goods($order)));

        $this->send($order, [
            'units' => [
                $line => 1,
            ],
        ]);
        $this->refundOne($order);
        self::assertSame([], $this->goods($order));
        self::assertSame([FulfilmentState::Sent, 1], $this->state($order), 'Nothing is left to do.');
    }

    public function testAWarehouseReportsAPartByArticleNumber(): void
    {
        $order = $this->paidOrder(2);
        $handling = self::getContainer()->get(OrderHandlingInterface::class);
        self::assertInstanceOf(OrderHandlingInterface::class, $handling);
        $number = (string) [...$order->getLines()][0]->getArticleNumber();

        $handling->sendPart($order->getId(), [
            $number => 1,
        ]);
        self::assertSame([FulfilmentState::Open, 1], $this->state($order));
        $handling->sendPart($order->getId(), [
            $number => 5,
        ]);
        self::assertSame([FulfilmentState::Sent, 2], $this->state($order));
    }

    private function refundOne(Order $order): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/submissions/' . $order->getSubmission()->getUuid() . '/refund', [
            'quantities' => [1],
            'idempotencyKey' => Uuid::v7()->toRfc4122(),
        ]);
        self::assertResponseIsSuccessful();
    }

    private function paidOrder(int $units): Order
    {
        $this->checkout();
        $this->fillCart($units);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');

        return $this->onlyOrder();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function send(Order $order, array $data): void
    {
        $this->move($order, 'sent', $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function move(Order $order, string $state, array $data = []): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/shop/orders/' . $order->getSubmission()->getUuid() . '/' . $state, $data);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function goods(Order $order): array
    {
        $this->client->request('GET', '/admin/api/hive/shop/orders/' . $order->getSubmission()->getUuid() . '/goods');
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['goods'];
    }

    /**
     * @return array{FulfilmentState|null, int} with the number of parcels
     */
    private function state(Order $order): array
    {
        $this->em->clear();
        $deliveries = self::getContainer()->get(DeliveriesInterface::class);
        self::assertInstanceOf(DeliveriesInterface::class, $deliveries);
        $delivery = $deliveries->ofSubmissions([$order->getSubmission()->getUuid()])[$order->getSubmission()->getUuid()] ?? null;

        return [$delivery?->state, \count($delivery->parcels ?? [])];
    }
}
