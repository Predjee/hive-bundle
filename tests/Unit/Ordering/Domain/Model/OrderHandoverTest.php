<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class OrderHandoverTest extends TestCase
{
    public function testAnOrderPaidLaterIsToldAtOnceAndAnOnlineOneOncePaid(): void
    {
        self::assertTrue($this->handover($this->order(OrderPaymentMethod::Offline))->isBehind());
        self::assertFalse($this->handover($this->order(OrderPaymentMethod::Online))->isBehind());
    }

    public function testACancelledOrderIsToldOnlyToASystemThatKnowsIt(): void
    {
        $order = $this->order(OrderPaymentMethod::Offline);
        $known = $this->handover($order);
        $known->taken(OrderState::Placed, 'B-1', null, new \DateTimeImmutable());
        self::assertFalse($known->isBehind());

        $order->cancelUnpaid(new \DateTimeImmutable());
        self::assertTrue($known->isBehind());
        self::assertFalse($this->handover($order)->isBehind());
    }

    public function testEachWaitIsLongerUpToADay(): void
    {
        $handover = $this->handover($this->order(OrderPaymentMethod::Offline));
        $now = new \DateTimeImmutable('2027-01-01 12:00');
        $waits = [];
        for ($try = 0; $try < 8; ++$try) {
            $handover->unanswered($now);
            $waits[] = intdiv($handover->getNextTryAt()->getTimestamp() - $now->getTimestamp(), 60);
        }

        self::assertSame([5, 15, 45, 135, 405, 1215, 1440, 1440], $waits);
        self::assertTrue($handover->isStuck());
        $handover->taken(OrderState::Placed, 'B-1', null, $now);
        self::assertFalse($handover->isStuck());
    }

    private function handover(Order $order): OrderHandover
    {
        return new OrderHandover($order, 'back_office', new \DateTimeImmutable());
    }

    private function order(OrderPaymentMethod $method): Order
    {
        return InvoiceFixtures::order(new Submission(new Form('form'), 'submission'), paymentMethod: $method);
    }
}
