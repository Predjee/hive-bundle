<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Application;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Shop\Application\Stock\LaterDelivery;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Application\Stock\UnitsLeft;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Submission\Application\Availability\ItemUnavailable;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Tests\Support\Shop\InMemoryStock;
use Yiggle\Hive\Tests\Support\Submission\InMemoryReservations;

final class ShopAvailabilityTest extends TestCase
{
    private InMemoryStock $stock;

    private InMemoryReservations $reservations;

    private MockClock $clock;

    private ShopAvailability $availability;

    protected function setUp(): void
    {
        $this->stock = new InMemoryStock([
            'shirt' => 3,
        ]);
        $this->reservations = new InMemoryReservations();
        $this->clock = new MockClock('2027-05-01 12:00');
        $form = new Form('checkout');
        $submissions = self::createStub(SubmissionRepositoryInterface::class);
        $submissions->method('findByUuid')->willReturnCallback(static fn (string $uuid): Submission => new Submission($form, $uuid));
        $this->availability = new ShopAvailability($this->stock, $this->reservations, $submissions, $this->clock, new LaterDelivery($this->createStub(TermsRepositoryInterface::class), $this->createStub(ProductDirectoryInterface::class)), new UnitsLeft($this->stock, $this->reservations, self::noSets(), $this->clock));
    }

    public function testAHoldLeavesTheStockAndCountsForOthersUntilItLapses(): void
    {
        $this->hold('a', 2);

        self::assertSame([3, 1], [$this->stock->onHand['shirt'], $this->availability->left($this->shirt())]);
        $this->hold('a', 3);
        self::assertSame(0, $this->availability->left($this->shirt()), 'A new attempt renews its own hold.');

        $this->clock->sleep(31 * 60);
        self::assertSame(3, $this->availability->left($this->shirt()));
    }

    public function testWhatOthersHoldIsRefused(): void
    {
        $this->hold('a', 2);

        $this->expectExceptionObject(new ItemUnavailable($this->shirt(), 2, 1));
        $this->hold('b', 2);
    }

    public function testAPaidOrderTakesItsUnitsOnceAndARefundPutsBackWhatIsRefunded(): void
    {
        $this->hold('a', 3);
        $this->availability->confirm('a');
        $this->availability->confirm('a');
        self::assertSame(0, $this->stock->onHand['shirt']);

        $this->availability->releaseUnits($this->shirt(), 1, 'a');
        self::assertSame(1, $this->stock->onHand['shirt']);
        $this->availability->releaseUnits($this->shirt(), 5, 'a');
        $this->availability->release('a');
        self::assertSame(3, $this->stock->onHand['shirt'], 'Never more than was sold.');
    }

    public function testAFailedPaymentOnlyDropsTheHold(): void
    {
        $this->hold('a', 2);
        $this->availability->release('a');

        self::assertSame([3, 3], [$this->stock->onHand['shirt'], $this->availability->left($this->shirt())]);
    }

    public function testAPaymentAfterItsHoldLapsedTakesWhatIsLeftAndTellsWhatIsShort(): void
    {
        $this->hold('late', 3);
        $this->clock->sleep(31 * 60);
        $this->hold('b', 2);
        $this->availability->confirm('late');

        self::assertSame(2, $this->stock->onHand['shirt'], 'What the other order holds stays there.');
        self::assertSame([
            'late' => 2,
        ], $this->reservations->overLimitBySubmission(['late', 'b']));

        $this->availability->releaseUnits($this->shirt(), 2, 'late');
        self::assertSame(2, $this->stock->onHand['shirt'], 'Units that were never there do not come back.');
        self::assertSame([], $this->reservations->overLimitBySubmission(['late']));
    }

    public function testAnItemThatIsNotCountedIsAlwaysThere(): void
    {
        $download = ShopAvailability::reference('download');
        $this->availability->reserve($download, 100, 'a', $this->clock->now()->modify('+30 minutes'));
        $this->availability->confirm('a');

        self::assertNull($this->availability->left($download));
        self::assertArrayNotHasKey('download', $this->stock->onHand);
    }

    private function hold(string $order, int $units): void
    {
        $this->availability->reserve($this->shirt(), $units, $order, $this->clock->now()->modify('+30 minutes'));
    }

    private function shirt(): ItemReference
    {
        return ShopAvailability::reference('shirt');
    }

    private static function noSets(): SetPartsInterface
    {
        $sets = self::createStub(SetPartsInterface::class);
        $sets->method('withParts')->willReturnArgument(0);

        return $sets;
    }
}
