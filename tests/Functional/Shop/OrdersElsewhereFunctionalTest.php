<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Ordering\Application\Handover\Message\TellOtherSystems;
use Yiggle\Hive\Ordering\Application\Handover\MessageHandler\TellOtherSystemsHandler;
use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;
use Yiggle\Hive\Ordering\Infrastructure\Check\OrderHandoverCheck;
use Yiggle\Hive\Ordering\Infrastructure\Scheduler\OrderHandoverTasks;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Tests\Kernel\ShopConnectedTestKernel;
use Yiggle\Hive\Tests\Support\Bridge\OutsideOrders;

/**
 * Orders of the bundle's shop in the back office of another one. What a bridge has to stand is tried here as well.
 */
final class OrdersElsewhereFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopConnectedTestKernel::class;
    }

    public function testAnOrderIsToldOnceItIsPaidAndEditorsSeeWhereItWent(): void
    {
        $this->place();
        self::assertSame([], $this->office()->orders, 'An online order waits for its payment.');

        $this->pay('Paid');
        $order = $this->onlyOrder();
        self::assertSame([
            $order->getId() => [
                'number' => $order->getSubmission()->getReference(),
                'state' => 'paid',
                'total' => 4000,
                'refunded' => 0,
                'email' => 'jan@example.test',
                'city' => 'Amsterdam',
                'country' => 'NL',
                'units' => [
                    'TS-0' => 2,
                ],
            ],
        ], $this->office()->orders);
        self::assertSame([null], $this->office()->references);

        $notice = $this->notice();
        self::assertSame(['info', 'This order is in Back office too, as B-1.', []], [$notice['tone'], $notice['text'], $notice['actions']]);
        self::assertSame([
            'url' => 'https://back-office.example.test/orders/1',
            'label' => 'Open in Back office',
        ], $notice['link'] ?? null);

        $this->round();
        self::assertCount(1, $this->office()->references, 'What is known there is not told again.');
    }

    public function testACorrectedAddressAndEmailReachTheSystemToo(): void
    {
        $this->place();
        $this->pay('Paid');
        $id = $this->onlyOrder()->getId();
        $uuid = $this->onlyOrder()->getSubmission()->getUuid();

        $this->client->jsonRequest('POST', '/admin/api/hive/shop/orders/' . $uuid . '/address', [
            'name' => 'Jan Bakker',
            'street' => 'Markt 2',
            'postalCode' => '3511 AA',
            'city' => 'Utrecht',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('Utrecht', $this->office()->orders[$id]['city']);

        $url = '/admin/api/hive/submissions/' . $uuid . '/answers';
        $this->client->request('GET', $url);
        /** @var array{email: string} $asked */
        $asked = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->client->jsonRequest('POST', $url, [
            'answers' => [
                $asked['email'] => 'jan.bakker@example.test',
            ],
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('jan.bakker@example.test', $this->office()->orders[$id]['email']);
        self::assertCount(1, $this->office()->orders);
    }

    public function testAnUnansweredOrderComesAgainUntilItArrives(): void
    {
        $this->office()->down = true;
        $this->place();
        $this->pay('Paid');
        self::assertSame('pending', $this->notice()['tone'], 'Away for a moment is no news.');
        $this->round();
        self::assertCount(1, $this->office()->references, 'It waits before the next try.');

        $this->round(later: true);
        $this->round(later: true);
        self::assertSame(['problem', 'Back office gives no answer, so it does not know this order as it is now. Hive keeps trying.'], [$this->notice()['tone'], $this->notice()['text']]);
        self::assertSame(CheckStatus::Warning, $this->check()->check()[0]->status);

        $this->office()->down = false;
        $this->round(later: true);
        self::assertCount(1, $this->office()->orders);
        self::assertSame(CheckStatus::Ok, $this->check()->check()[0]->status);
    }

    public function testAnOrderWhoseAnswerGotLostIsNotMadeTwice(): void
    {
        $this->office()->losesItsAnswer = true;
        $this->place();
        $this->pay('Paid');
        $this->office()->losesItsAnswer = false;
        $this->round(later: true);

        self::assertCount(1, $this->office()->orders);
        self::assertSame([null, null], $this->office()->references);
    }

    public function testARefusedOrderWaitsForAnEditorWhoTriesAgain(): void
    {
        $this->office()->refuses = 'Article TS-0 does not exist.';
        $this->place();
        $this->pay('Paid');
        $this->round(later: true);
        self::assertCount(1, $this->office()->references, 'Trying again by itself is no use.');
        $notice = $this->notice();
        self::assertSame(['problem', 'Back office did not take this order: Article TS-0 does not exist.'], [$notice['tone'], $notice['text']]);
        $this->client->jsonRequest('GET', '/admin/api/hive/shop/orders?view=to_do');
        self::assertStringContainsString('"notPassedOn":true', (string) $this->client->getResponse()->getContent());

        $this->office()->refuses = null;
        $endpoint = $notice['actions'][0]['endpoint'];
        $this->client->jsonRequest('POST', $endpoint);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('on its way again', (string) $this->client->getResponse()->getContent());
        self::assertCount(1, $this->office()->orders);
        self::assertSame('info', $this->notice()['tone']);

        $this->client->jsonRequest('POST', $endpoint);
        self::assertResponseIsSuccessful();
        self::assertCount(2, $this->office()->references, 'A second click does nothing.');
    }

    public function testASystemThatHasNothingToDoWithAnOrderIsLeftAlone(): void
    {
        $this->office()->wantsNothing = true;
        $this->place();
        $this->pay('Paid');
        $this->round(later: true);

        self::assertCount(1, $this->office()->references);
        self::assertSame(0, $this->em->getRepository(OrderHandover::class)->count([]));
    }

    public function testARefundReachesTheSystemWithTheNumberItGave(): void
    {
        $this->place();
        $this->pay('Paid');
        $this->client->jsonRequest('POST', '/admin/api/hive/submissions/' . $this->onlyOrder()->getSubmission()->getUuid() . '/refund', [
            'idempotencyKey' => '0192e7a0-0000-7000-8000-000000000001',
        ]);
        self::assertResponseIsSuccessful();

        self::assertSame([null, 'B-1'], $this->office()->references);
        self::assertSame(['refunded', 4000], array_values(array_intersect_key(array_values($this->office()->orders)[0], array_flip(['state', 'refunded']))));
    }

    public function testTheScheduleGoesRoundOnlyWithASystemConnected(): void
    {
        $tasks = self::getContainer()->get('test.order_handover_tasks');
        self::assertInstanceOf(OrderHandoverTasks::class, $tasks);

        self::assertCount(1, $tasks->tasks());
        self::assertContains(TellOtherSystems::class, (array) self::getContainer()->getParameter(SetupCheckParameters::QUEUED_MESSAGES));
        self::assertSame([], new OrderHandoverTasks(new \Yiggle\Hive\Ordering\Application\Connection\ConnectedOrders())->tasks());
    }

    private function place(): void
    {
        $this->checkout();
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        $this->order();
    }

    private function round(bool $later = false): void
    {
        $this->em->clear();
        if ($later) {
            $this->em->createQuery('UPDATE ' . OrderHandover::class . ' h SET h.nextTryAt = :past')->setParameter('past', new \DateTimeImmutable('-1 minute'))->execute();
        }
        $handler = self::getContainer()->get('test.tell_other_systems');
        self::assertInstanceOf(TellOtherSystemsHandler::class, $handler);
        $handler(new TellOtherSystems());
        $this->em->clear();
    }

    /**
     * @return array{tone: string, text: string, link?: array{url: string, label: string}, actions: list<array{endpoint: string}>}
     */
    private function notice(): array
    {
        $this->client->jsonRequest('GET', '/admin/api/hive/submissions/' . $this->onlyOrder()->getSubmission()->getUuid());
        self::assertResponseIsSuccessful();
        /** @var array{sections: list<array{type: string, tone: string, text: string, actions: list<array{endpoint: string}>}>} $detail */
        $detail = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $notices = array_values(array_filter($detail['sections'], static fn (array $section): bool => $section['type'] === 'notice' && str_contains($section['text'], 'Back office')));
        self::assertCount(1, $notices);

        return $notices[0];
    }

    private function office(): OutsideOrders
    {
        $office = self::getContainer()->get(OutsideOrders::class);
        self::assertInstanceOf(OutsideOrders::class, $office);

        return $office;
    }

    private function check(): OrderHandoverCheck
    {
        $check = self::getContainer()->get('test.order_handover_check');
        self::assertInstanceOf(OrderHandoverCheck::class, $check);

        return $check;
    }
}
