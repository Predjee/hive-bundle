<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\Refund;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Application\Refund\RefundPlacesReleaser;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineOrigin;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundRequest;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Submission\Application\Availability\AvailabilityInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Reservation;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Ordering\RefundFixtures;
use Yiggle\Hive\Tests\Support\Submission\InMemoryCapacityCounter;
use Yiggle\Hive\Tests\Support\Submission\InMemoryReservations;
use Yiggle\Hive\Tests\Support\Submission\RecordingAvailability;
use Yiggle\Hive\Tests\Support\Submission\RecordingUnitAvailability;

final class RefundPlacesReleaserTest extends TestCase
{
    public function testARefundThatWasAskedToReleaseThePlacesGivesThemBack(): void
    {
        $availability = new RecordingAvailability();

        $this->releaser($availability)(new OrderRefundedEvent(...$this->refunded(releasePlaces: true)));

        self::assertCount(1, $availability->calls);
        self::assertStringStartsWith('release ', $availability->calls[0]);
    }

    public function testARefundKeepsThePlacesUnlessAsked(): void
    {
        $availability = new RecordingAvailability();

        $this->releaser($availability)(new OrderRefundedEvent(...$this->refunded(releasePlaces: false)));

        self::assertSame([], $availability->calls);
    }

    public function testAPartOfARegistrationOfThreeDoesNotGiveAwayThePlacesOfTheOthers(): void
    {
        $availability = new RecordingAvailability();
        [$order, $payment] = $this->shirtsAndCap();
        $submission = Submission::of($order->getSubmission());
        $held = new Reservation($submission, ItemReference::form('walk'), 3, new \DateTimeImmutable('+1 hour'), new \DateTimeImmutable());
        $held->confirm();

        $this->releaser($availability, $held)($this->refundOf($order, $payment, [[
            'line' => (int) $order->getLines()[0]->getId(),
            'quantity' => 1,
            'grossMinor' => 1000,
            'taxMinor' => 174,
        ]]));

        self::assertSame([], $availability->calls);
    }

    public function testOnlyTheRefundedUnitsAreGivenBackWhereUnitsAreCounted(): void
    {
        $units = new RecordingUnitAvailability();
        [$order, $payment] = $this->shirtsAndCap();
        $shirt = $order->getLines()[0];

        $this->releaser($units)($this->refundOf($order, $payment, [[
            'line' => (int) $shirt->getId(),
            'quantity' => 1,
            'grossMinor' => 1000,
            'taxMinor' => 174,
        ]]));

        self::assertSame(['release sku:shirt 1 of ' . $order->getSubmission()->getUuid()], $units->calls);
    }

    public function testARefundOfAnAmountGivesNoUnitsBack(): void
    {
        $units = new RecordingUnitAvailability();
        [$order, $payment] = $this->shirtsAndCap();

        $this->releaser($units)($this->refundOf($order, $payment, [[
            'line' => (int) $order->getLines()[0]->getId(),
            'quantity' => 0,
            'grossMinor' => 500,
            'taxMinor' => 87,
        ]]));

        self::assertSame([], $units->calls);
    }

    /**
     * @return array{Order, SubmissionPayment}
     */
    private function shirtsAndCap(): array
    {
        [$placed, $payment] = RefundFixtures::paidOrder();
        $lines = [];
        foreach ([['shirt', 3], ['cap', 1]] as $position => [$sku, $quantity]) {
            $line = new OrderLine($position, OrderLineKind::Item, new OrderLineText($sku), new OrderLineAmounts($quantity, 1000, true, 826 * $quantity, 174 * $quantity, 1000 * $quantity), origin: new OrderLineOrigin(itemReference: 'sku:' . $sku));
            new \ReflectionProperty($line, 'id')->setValue($line, 40 + $position);
            $lines[] = $line;
        }

        return [new Order(Submission::of($placed->getSubmission()), 'EUR', $lines, new \DateTimeImmutable('2027-03-01')), $payment];
    }

    /**
     * @param list<array{line: int, quantity: int, grossMinor: int, taxMinor: int}> $lines
     */
    private function refundOf(Order $order, SubmissionPayment $payment, array $lines): OrderRefundedEvent
    {
        $refund = new Refund($order, $payment, 1, new RefundRequest('key', new \DateTimeImmutable(), true), array_sum(array_column($lines, 'grossMinor')), $lines);

        return new OrderRefundedEvent($order, 'refund:' . $refund->getId(), $refund);
    }

    private function releaser(AvailabilityInterface $availability, Reservation ...$held): RefundPlacesReleaser
    {
        $reservations = new InMemoryReservations();
        $reservations->save(...$held);

        return new RefundPlacesReleaser(new SubmissionReservations(new CapacityService(new InMemoryCapacityCounter()), $reservations, [$availability]));
    }

    /**
     * @return array{0: \Yiggle\Hive\Ordering\Domain\Model\Order, 1: string, 2: Refund}
     */
    private function refunded(bool $releasePlaces): array
    {
        [$order, $payment] = RefundFixtures::paidOrder();
        $line = $order->getLines()[0];
        $refund = new Refund($order, $payment, 1, new RefundRequest('key', new \DateTimeImmutable(), $releasePlaces), $line->getGrossMinor(), [[
            'line' => (int) $line->getId(),
            'quantity' => $line->getQuantity(),
            'grossMinor' => $line->getGrossMinor(),
            'taxMinor' => $line->getTaxMinor(),
        ]]);

        return [$order, 'refund:' . $refund->getId(), $refund];
    }
}
