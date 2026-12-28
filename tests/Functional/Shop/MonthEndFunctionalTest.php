<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;

/**
 * What a bookkeeper does at the end of the month: the report, its file, the orders, the money and the gift cards have to say the same, to the cent.
 */
final class MonthEndFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testEverythingAddsUpToTheCent(): void
    {
        // An amount that no rate divides evenly.
        $this->price($this->shirt->getId(), 1337);
        $this->em->flush();
        $this->checkout();
        $orders = [$this->paidOrder(1), $this->paidOrder(3), $this->paidOrder(2), $this->paidOrder(7)];
        $card = $this->card(1500);
        $this->fillCart(2);
        $this->client->submitForm('Use it', [
            'gift_card' => $card,
        ]);
        $this->client->followRedirect();
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $withCard = $this->latest($orders);

        $this->refund($orders[1], 1);
        $this->refund($orders[1], 1);
        $this->refund($orders[1], 1);
        $this->refund($orders[3], 3);
        $this->refund($withCard, 1);
        $this->refund($withCard, 1);

        $returned = [$orders[1]->getSubmission()->getReference(), $withCard->getSubmission()->getReference()];
        $this->em->clear();
        $sold = array_sum(array_map(static fn (Order $order): int => $order->getTotal()->minor, $this->em->getRepository(Order::class)->findAll()));
        $back = array_sum(array_map(static fn (Refund $refund): int => $refund->getAmountMinor(), $this->em->getRepository(Refund::class)->findAll()));
        self::assertSame(15 * 1337, $sold);
        self::assertSame(8 * 1337, $back);

        $report = $this->report();
        self::assertSame([$sold - $back, $back], [$report['gross'], $report['refunded']]);
        self::assertSame($report['gross'], $report['net'] + $report['tax']);
        self::assertGreaterThan(0, $report['tax']);
        self::assertSame($report['gross'], array_sum(array_column($report['means'], 'gross')), 'Where the money came in adds up to what was sold.');
        self::assertSame(['online'], array_column($report['means'], 'key'), 'All of the card went back on it.');
        self::assertSame(1500, $this->em->getRepository(GiftCard::class)->findAll()[0]->getBalance()->minor);

        $file = $this->file();
        self::assertSame([$report['net'], $report['tax'], $report['gross']], [$this->sum($file, 'Excl. VAT'), $this->sum($file, 'VAT'), $this->sum($file, 'Incl. VAT')]);

        foreach ($returned as $reference) {
            $rows = array_filter($file, static fn (array $row): bool => $row['Order number'] === $reference);
            self::assertSame([0, 0, 0], [$this->sum($rows, 'Excl. VAT'), $this->sum($rows, 'VAT'), $this->sum($rows, 'Incl. VAT')], 'Refunded in parts, nothing is left of an order: also no cent of tax.');
        }
    }

    private function card(int $minor): string
    {
        $card = new GiftCard(new Money($minor, 'EUR'), new \DateTimeImmutable());
        $this->em->persist($card);
        $this->em->flush();

        return $card->getCode();
    }

    /**
     * @param list<Order> $known
     */
    private function latest(array $known): Order
    {
        $ids = array_map(static fn (Order $order): string => $order->getId(), $known);
        $order = array_find($this->em->getRepository(Order::class)->findAll(), static fn (Order $order): bool => ! \in_array($order->getId(), $ids, true));
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }

    private function refund(Order $order, int $units): void
    {
        static $keys = 0;
        $this->client->jsonRequest('POST', '/admin/api/hive/submissions/' . $order->getSubmission()->getUuid() . '/refund', [
            'idempotencyKey' => 'month-end-' . ++$keys,
            'quantities' => [
                '0' => $units,
            ],
        ]);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
    }

    /**
     * @return array{net: int, tax: int, gross: int, refunded: int, means: list<array{key: string, gross: int}>}
     */
    private function report(): array
    {
        $this->client->request('GET', '/admin/api/hive/sales-report?' . $this->today());
        self::assertResponseIsSuccessful();
        /** @var array{sales: list<array{net: int, tax: int, gross: int, refunded: int, means: list<array{key: string, gross: int}>}>} $report */
        $report = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertCount(1, $report['sales']);

        return $report['sales'][0];
    }

    /**
     * @return list<array<string, string>>
     */
    private function file(): array
    {
        $this->client->request('GET', '/admin/api/hive/sales-report/orders.csv?' . $this->today());
        self::assertResponseIsSuccessful();
        $lines = array_filter(explode("\n", str_replace("\xEF\xBB\xBF", '', $this->client->getInternalResponse()->getContent())), static fn (string $line): bool => trim($line) !== '');
        $rows = array_map(static fn (string $line): array => array_map(strval(...), str_getcsv(trim($line), escape: '')), array_values($lines));
        $head = array_shift($rows) ?? [];

        return array_map(static fn (array $row): array => array_combine($head, $row), $rows);
    }

    /**
     * @param array<array<string, string>> $rows
     */
    private function sum(array $rows, string $column): int
    {
        return array_sum(array_map(static fn (array $row): int => (int) round((float) str_replace(',', '', $row[$column]) * 100), $rows));
    }

    private function today(): string
    {
        $clock = self::getContainer()->get(SiteClock::class);
        self::assertInstanceOf(SiteClock::class, $clock);
        $day = $clock->today()->format('Y-m-d');

        return http_build_query([
            'from' => $day,
            'until' => $day,
        ]);
    }
}
