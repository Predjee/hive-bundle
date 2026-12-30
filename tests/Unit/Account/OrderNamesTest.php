<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Account;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Account\Application\Section\OrdersOfCustomer;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;

final class OrderNamesTest extends TestCase
{
    public function testAnOrderOfTicketsIsCalledAfterTheTickets(): void
    {
        $order = self::createStub(OrderInterface::class);
        $order->method('getLines')->willReturn([$this->line('# 1', 1, 'Adult'), $this->line('# 1', 1, 'Audio guide'), $this->line('# 2', 2, 'Adult'), $this->line('Table for six', null, 'Yes')]);

        self::assertSame(['Adult', 'Audio guide', 'Table for six'], new \ReflectionMethod(OrdersOfCustomer::class, 'items')->invoke(null, $order));
    }

    private function line(string $title, ?int $row, string $chosen): OrderLineInterface
    {
        $line = self::createStub(OrderLineInterface::class);
        $line->method('getKind')->willReturn(OrderLineKind::Item);
        $line->method('getSourceField')->willReturn('field');
        $line->method('getSourceOption')->willReturn('option');
        $line->method('getItemTitle')->willReturn($title);
        $line->method('getRow')->willReturn($row);
        $line->method('getDescription')->willReturn($chosen);
        $line->method('getLabel')->willReturn('Ticket');

        return $line;
    }
}
