<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\Refund;

/**
 * Forty orders that go every way an order can go: afterwards the shelf, the money and the lists still agree.
 */
final class BusyWeekFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const int START = 200;

    public function testTheShelfTheMoneyAndTheListsStillAgree(): void
    {
        $this->checkout();
        $this->stock(self::START);
        $gone = $open = $income = $toDo = $all = 0;
        for ($number = 0; $number < 40; ++$number) {
            $units = 1 + $number * 7 % 4;
            $uuid = $this->place($units);
            ++$all;
            switch ($number * 5 % 7) {
                case 0: // Paid and to do.
                    $this->pay('Paid');
                    [$gone, $income, $toDo] = [$gone + $units, $income + $units, $toDo + 1];
                    break;
                case 1: // The bank says no.
                    $this->pay('Failed');
                    break;
                case 2: // Paid and sent.
                    $this->pay('Paid');
                    $this->ask('shop/orders/' . $uuid . '/sent');
                    [$gone, $income] = [$gone + $units, $income + $units];
                    break;
                case 3: // Paid, one unit back while it is not sent, and back on the shelf.
                    $this->pay('Paid');
                    $this->refund($uuid, 1, true);
                    [$gone, $income, $toDo] = [$gone + $units - 1, $income + $units - 1, $toDo + ($units > 1 ? 1 : 0)];
                    break;
                case 4: // Paid, cancelled and paid back.
                    $this->pay('Paid');
                    $this->ask('submissions/' . $uuid . '/cancel', [
                        'releasePlaces' => true,
                    ]);
                    $this->refund($uuid, $units, false);
                    break;
                case 5: // Sent, and it broke on the way: money back, nothing on the shelf.
                    $this->pay('Paid');
                    $this->ask('shop/orders/' . $uuid . '/sent');
                    $this->refund($uuid, $units, false);
                    $gone += $units;
                    break;
                default: // Left at the payment page: kept for now.
                    $open += $units;
            }
        }

        $this->em->clear();
        self::assertSame(self::START - $gone, $this->em->find(Stock::class, $this->small)?->getOnHand());
        $sold = array_sum(array_map(static fn (Order $order): int => $order->getPaidAt() === null ? 0 : $order->getTotal()->minor, $this->em->getRepository(Order::class)->findAll()));
        $back = array_sum(array_map(static fn (Refund $refund): int => $refund->getAmountMinor(), $this->em->getRepository(Refund::class)->findAll()));
        self::assertSame($income * 2000, $sold - $back);
        $this->client->request('GET', '/admin/api/hive/shop/orders?view=all');
        $counts = array_column($this->answer()['counts'], 'count', 'key');
        self::assertSame([$toDo, $all], [$counts['to_do'], $counts['all']]);
        self::assertGreaterThan(0, $open);
    }

    private function place(int $units): string
    {
        $this->client->getCookieJar()->clear();
        $this->client->setServerParameter('REMOTE_ADDR', \sprintf('2001:db8:%x:%x::1', random_int(0, 0xFFFF), random_int(0, 0xFFFF)));
        $before = array_map(static fn (Order $order): string => $order->getId(), $this->em->getRepository(Order::class)->findAll());
        $this->fillCart($units);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->em->clear();
        $new = array_find($this->em->getRepository(Order::class)->findAll(), static fn (Order $order): bool => ! \in_array($order->getId(), $before, true));

        return $new?->getSubmission()->getUuid() ?? self::fail('Nothing was ordered.');
    }

    private function refund(string $uuid, int $units, bool $release): void
    {
        $this->ask('submissions/' . $uuid . '/refund', [
            'idempotencyKey' => 'busy-week-' . $uuid,
            'quantities' => [
                '0' => $units,
            ],
            'releasePlaces' => $release,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function ask(string $path, array $data = []): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/' . $path, $data);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
    }

    /**
     * @return array{counts: list<array{key: string, count: int}>}
     */
    private function answer(): array
    {
        /** @var array{counts: list<array{key: string, count: int}>} $answer */
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $answer;
    }
}
