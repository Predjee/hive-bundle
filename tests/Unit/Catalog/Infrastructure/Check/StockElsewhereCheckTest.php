<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Catalog\Application\Set\SetStock;
use Yiggle\Hive\Catalog\Application\Stock\CatalogStock;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockOnTopInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockProxy;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;
use Yiggle\Hive\Catalog\Infrastructure\Check\StockElsewhereCheck;
use Yiggle\Hive\Tests\Support\Shop\InMemoryStock;

final class StockElsewhereCheckTest extends TestCase
{
    public function testTheStockThatIsFilledInIsTheOneThatIsRead(): void
    {
        $own = new SetStock(new StockProxy(new \ReflectionClass(CatalogStock::class)->newLazyGhost(static fn (): null => null), self::createStub(ProductDirectoryInterface::class), new LockFactory(new InMemoryStore())), self::createStub(SetPartsInterface::class));
        $elsewhere = new InMemoryStock([]);

        self::assertSame([], $this->messages($own, true));
        self::assertSame([], $this->messages($elsewhere, false));
        $onTop = self::createStub(StockOnTopInterface::class);
        $onTop->method('below')->willReturn($own);
        self::assertSame([], $this->messages($onTop, true), 'What a ticket adds.');
        self::assertStringContainsString('nothing ever sells out', $this->messages($own, false)[0]);
        self::assertStringContainsString('Set catalog.count_stock to false', $this->messages($elsewhere, true)[0]);
    }

    /**
     * @return list<string>
     */
    private function messages(StockInterface $stock, bool $counted): array
    {
        return array_map(static fn (\Yiggle\Hive\Shared\Application\Check\CheckResult $result): string => $result->message, new StockElsewhereCheck($stock, new StockUse($counted))->check());
    }
}
