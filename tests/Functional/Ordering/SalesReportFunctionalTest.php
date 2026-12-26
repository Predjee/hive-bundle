<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ordering;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

/**
 * The figures of an order of € 28,00, at two rates, with a discount.
 */
final class SalesReportFunctionalTest extends FunctionalTestCase
{
    use PaidRefundSubmission;

    private const string URI = '/admin/api/hive/sales-report';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        // The in-memory database lives as long as the kernel.
        $this->client->disableReboot();
    }

    public function testAPaidOrderCountsPerRateOnTheDayItWasPaid(): void
    {
        $this->paidSubmission();

        $sales = $this->report(self::today())['sales'];
        self::assertCount(1, $sales);
        self::assertSame(['EUR', 1, 2405, 395, 2800, 0], [$sales[0]['currency'], $sales[0]['orders'], $sales[0]['net'], $sales[0]['tax'], $sales[0]['gross'], $sales[0]['refunded']]);
        self::assertSame([['Netherlands', '21', 1488, 312], ['Netherlands', '9', 917, 83]], array_map(static fn (array $rate): array => [$rate['place'], $rate['percentage'], $rate['net'], $rate['tax']], $sales[0]['rates']), 'The discount is taken off its rate.');
        self::assertSame(['Workshop'], array_column($sales[0]['forms'], 'title'));

        self::assertSame([], $this->report('2020-01-01')['sales']);
        self::assertSame([], $this->report(self::today(), 'placed')['sales'], 'It was placed on another day.');
        self::assertSame(2800, $this->report('2027-03-01', 'placed')['sales'][0]['gross']);
    }

    public function testWhatIsPaidBackIsTakenOffAtItsRateAndNamedApart(): void
    {
        $this->paidSubmission();
        $this->client->jsonRequest('POST', '/admin/api/hive/submissions/refund-submission/refund', [
            'idempotencyKey' => 'one-book',
            'quantities' => [
                '1' => 1,
            ],
        ]);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());

        $sales = $this->report(self::today())['sales'][0];
        self::assertSame([1488, 312, 1800, 1000], [$sales['net'], $sales['tax'], $sales['gross'], $sales['refunded']]);
        self::assertSame([1800, 0], array_column($sales['rates'], 'gross'));
    }

    public function testEveryOrderAndRefundIsAFileForTheBooksWithoutNames(): void
    {
        $this->paidSubmission();
        $this->client->request('GET', self::URI . '/orders.csv?' . http_build_query([
            'from' => self::today(),
            'until' => self::today(),
        ]));

        self::assertResponseIsSuccessful();
        $file = $this->client->getInternalResponse()->getContent();
        self::assertStringContainsString('"Order number"', $file);
        self::assertStringContainsString('14.88,3.12,18.00,EUR,Online', $file);
        self::assertStringContainsString('9.17,0.83,10.00,EUR,Online', $file);
        self::assertStringNotContainsString('ann@example.test', $file);
    }

    public function testItNeedsItsOwnRightAndARealPeriod(): void
    {
        $refused = '/UnprocessableEntityHttpException/';
        $this->expectLoggedErrors($refused, $refused, $refused);
        foreach (['2026-13-01', '', '2020-01-01&until=2019-01-01'] as $from) {
            $this->client->request('GET', self::URI . '?from=' . $from);
            self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $security = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $security);
        $security->deny(OrderingAdminKeys::SALES_REPORT_SECURITY_CONTEXT, PermissionTypes::VIEW);
        $this->client->request('GET', self::URI . '?from=2026-01-01&until=2026-01-31');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    private static function today(): string
    {
        // The day of the business, whose clock may be another one than that of the server.
        $clock = self::getContainer()->get(SiteClock::class);
        self::assertInstanceOf(SiteClock::class, $clock);

        return $clock->today()->format('Y-m-d');
    }

    /**
     * @return array{sales: list<array{currency: string, orders: int, net: int, tax: int, gross: int, refunded: int, rates: list<array{place: ?string, percentage: ?string, net: int, tax: int, gross: int}>, forms: list<array{title: string}>}>}
     */
    private function report(string $day, string $basis = 'paid'): array
    {
        $this->client->catchExceptions(false);
        $this->client->request('GET', self::URI . '?' . http_build_query([
            'from' => $day,
            'until' => $day,
            'basis' => $basis,
        ]));
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());

        /** @var array{sales: list<array{currency: string, orders: int, net: int, tax: int, gross: int, refunded: int, rates: list<array{place: ?string, percentage: ?string, net: int, tax: int, gross: int}>, forms: list<array{title: string}>}>} */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
