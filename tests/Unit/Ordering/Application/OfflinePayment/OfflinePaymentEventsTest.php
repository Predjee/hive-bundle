<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\OfflinePayment;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePayments;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaymentReceivedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryOrders;

final class OfflinePaymentEventsTest extends TestCase
{
    /**
     * @var list<object>
     */
    private array $told = [];

    private OfflinePayments $payments;

    private Order $order;

    private \DateTimeImmutable $today;

    #[\Override]
    protected function setUp(): void
    {
        $events = new EventDispatcher();
        foreach ([OrderPaymentReceivedEvent::class, OrderPaidEvent::class] as $event) {
            $events->addListener($event, function (object $event): void {
                $this->told[] = $event;
            });
        }
        $this->today = new \DateTimeImmutable('2027-03-10');
        $this->payments = new OfflinePayments($this->createStub(SubmissionRepositoryInterface::class), $events, new SiteClock(clock: new MockClock('2027-03-10 12:00')), new InMemoryOrders());

        $submission = new Submission(new Form('form'), 'a');
        $submission->complete();
        $this->order = InvoiceFixtures::order($submission, placedAt: new \DateTimeImmutable('2027-03-01 10:00'), paymentMethod: OrderPaymentMethod::Offline);
    }

    public function testEachAmountReceivedIsToldAndTheLastOneBeforeTheOrderIsPaid(): void
    {
        $first = $this->payments->receive($this->order, 1000, $this->today);
        $last = $this->payments->receive($this->order, null, $this->today);

        self::assertCount(3, $this->told);
        [$firstEvent, $lastEvent, $paid] = $this->told;
        self::assertInstanceOf(OrderPaymentReceivedEvent::class, $firstEvent);
        self::assertSame($first?->getId(), $firstEvent->paymentId);
        self::assertSame(1000, $firstEvent->amount->minor);
        self::assertSame('EUR', $firstEvent->amount->currency);
        self::assertSame('2027-03-10', $firstEvent->receivedOn->format('Y-m-d'));
        self::assertInstanceOf(OrderPaymentReceivedEvent::class, $lastEvent);
        self::assertSame($last?->getId(), $lastEvent->paymentId);
        self::assertInstanceOf(OrderPaidEvent::class, $paid);
    }

    public function testASettledDifferenceOnlyPaysTheOrder(): void
    {
        $this->payments->receive($this->order, $this->order->getTotal()->minor - 50, $this->today);
        $this->told = [];

        $this->payments->settleDifference($this->order, 'Bank charges', $this->today);

        self::assertCount(1, $this->told);
        self::assertInstanceOf(OrderPaidEvent::class, $this->told[0]);
    }

    public function testMoneyPaidBackIsNoPaymentReceived(): void
    {
        $this->payments->receive($this->order, $this->order->getTotal()->minor + 500, $this->today);
        $this->told = [];

        $this->payments->payBack($this->order, 500, $this->today);

        self::assertSame([], $this->told);
    }
}
