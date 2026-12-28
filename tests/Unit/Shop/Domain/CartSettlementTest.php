<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Domain;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\Model\Cart;

/**
 * Everything happens in one and the same second.
 */
final class CartSettlementTest extends TestCase
{
    private Cart $cart;

    private \DateTimeImmutable $now;

    #[\Override]
    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2027-03-02 09:00');
        $this->cart = new Cart('token', $this->now);
        $this->want('shirt', 2);
        $this->cart->order('order', $this->now);
    }

    public function testWhatWasOrderedLeavesTheCart(): void
    {
        $this->cart->settle();

        self::assertSame([], $this->cart->getLines());
        self::assertNull($this->cart->getOrderedWith());
    }

    public function testWhatWasAddedAfterOrderingStays(): void
    {
        $this->want('socks', 1);

        $this->cart->settle();

        self::assertCount(2, $this->cart->getLines());
    }

    public function testMoreOfTheSameStaysToo(): void
    {
        $this->want('shirt', 3);

        $this->cart->settle();

        self::assertCount(1, $this->cart->getLines());
    }

    public function testLookingAtTheCartOrChangingItBackIsNoChange(): void
    {
        $this->cart->used($this->now->modify('+5 minutes'));
        $this->want('shirt', 2, 1800);
        $this->want('socks', 1);
        $this->cart->remove('socks');

        $this->cart->settle();

        self::assertSame([], $this->cart->getLines());
    }

    private function want(string $item, int $units, int $minor = 2000): void
    {
        $this->cart->want($item, $item, $item, $units, new Money($minor, 'EUR'));
    }
}
