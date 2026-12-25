<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\Stock\CatalogStock;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Infrastructure\Check\StockElsewhereCheck;
use Yiggle\Hive\Tests\Support\Shop\InMemoryStock;

final class StockElsewhereCheckTest extends TestCase
{
    public function testTheStockThatIsFilledInIsTheOneThatIsRead(): void
    {
        $own = new \ReflectionClass(CatalogStock::class)->newLazyGhost(static fn (): null => null);
        $elsewhere = new InMemoryStock([]);

        self::assertSame([], $this->messages($own, true));
        self::assertSame([], $this->messages($elsewhere, false));
        self::assertStringContainsString('nothing ever sells out', $this->messages($own, false)[0]);
        self::assertStringContainsString('Set catalog.count_stock to false', $this->messages($elsewhere, true)[0]);
    }

    /**
     * @return list<string>
     */
    private function messages(StockInterface $stock, bool $counted): array
    {
        return array_map(static fn (\Yiggle\Hive\Shared\Application\Check\CheckResult $result): string => $result->message, new StockElsewhereCheck($stock, $counted)->check());
    }
}
