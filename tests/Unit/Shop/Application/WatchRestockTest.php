<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Application;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Domain\Event\StockChangedEvent;
use Yiggle\Hive\Shop\Application\Stock\Message\TellBackInStock;
use Yiggle\Hive\Shop\Application\Stock\WatchRestock;
use Yiggle\Hive\Shop\Domain\Repository\StockAlertRepositoryInterface;

final class WatchRestockTest extends TestCase
{
    #[TestWith([0, 3, true, true])]
    #[TestWith([0, null, true, true], 'no longer counted, so always there')]
    #[TestWith([0, 3, false, false], 'nobody waits')]
    #[TestWith([2, 5, true, false], 'it was there')]
    #[TestWith([1, 0, true, false], 'the last one went')]
    #[TestWith([null, 4, true, false], 'it was not counted')]
    public function testOnlyWhatComesBackIsTold(?int $previous, ?int $onHand, bool $awaited, bool $isTold): void
    {
        $alerts = self::createStub(StockAlertRepositoryInterface::class);
        $alerts->method('has')->willReturn($awaited);
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects($isTold ? $this->once() : $this->never())->method('dispatch')->willReturnCallback(static function (object $message): Envelope {
            self::assertEquals(new TellBackInStock('product', 'item'), $message);

            return new Envelope($message);
        });

        new WatchRestock($alerts, $bus)->changed(new StockChangedEvent('product', 'item', $onHand, $previous));
    }
}
