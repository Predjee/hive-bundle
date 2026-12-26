<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Tests\Kernel\ShopConnectedTestKernel;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShop;
use Yiggle\Hive\Tests\Support\Bridge\OutsideStock;

/**
 * Several systems beside each other, the bundle's own first.
 */
final class ConnectedFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopConnectedTestKernel::class;
    }

    public function testAProductWithAPriceHereIsSoldHereOnly(): void
    {
        $this->shop()->prices = [
            'TS-0' => 900,
            'TS-1' => 900,
        ];
        $this->open($this->small);
        self::assertSelectorTextContains('.hive-catalog-price', '€20.00');
        self::assertSelectorNotExists('a.hive-catalog-order__button');

        $this->price($this->shirt->getId(), 2000, '-2 hours');
        $this->em->createQuery('DELETE FROM ' . \Yiggle\Hive\Shop\Domain\Model\Price::class . ' p')->execute();
        $this->open($this->small);
        self::assertSelectorTextContains('.hive-catalog-price', '€9.00');
        self::assertSelectorExists('a.hive-catalog-order__button[href="https://shop.example.test/ts-0"]');
    }

    public function testWhatIsNotCountedHereIsSoldFromTheConnectedStock(): void
    {
        $this->outside()->units['TS-0'] = 3;
        $this->checkout();
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        self::assertSame(1, $this->outside()->units['TS-0']);

        $this->stock(5);
        self::assertSame(5, $this->proxy()->onHand($this->small), 'A count here comes first.');
        $this->proxy()->take($this->small, 1);
        self::assertSame([4, 1], [$this->proxy()->onHand($this->small), $this->outside()->units['TS-0']]);
    }

    public function testNothingIsOrderedWhileTheConnectedStockDoesNotAnswer(): void
    {
        $this->outside()->units['TS-0'] = 3;
        $this->outside()->down = true;

        self::assertNull($this->proxy()->onHand($this->small));
        self::assertSame(0, $this->proxy()->exclusively($this->small, static fn (?int $units): ?int => $units));
        $this->expectLoggedErrors('/A connected stock did not answer/', '/A connected stock did not answer/');
    }

    private function shop(): OutsideShop
    {
        $shop = self::getContainer()->get(OutsideShop::class);

        return $shop instanceof OutsideShop ? $shop : self::fail('No shop.');
    }

    private function outside(): OutsideStock
    {
        $stock = self::getContainer()->get(OutsideStock::class);

        return $stock instanceof OutsideStock ? $stock : self::fail('No stock.');
    }

    private function proxy(): StockInterface
    {
        $stock = self::getContainer()->get(StockInterface::class);

        return $stock instanceof StockInterface ? $stock : self::fail('No stock.');
    }
}
