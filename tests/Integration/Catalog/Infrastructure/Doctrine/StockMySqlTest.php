<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Catalog\Infrastructure\Doctrine;

use Yiggle\Hive\Tests\Kernel\MySqlCatalogTestKernel;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;

/**
 * Two buyers never get the last unit, parallel deliveries lose no unit, and counts go with what they count.
 */
final class StockMySqlTest extends MySqlConcurrencyTestCase
{
    private const string REQUEST = __DIR__ . '/../../../../Support/Concurrency/take-stock.php';

    private const string PRODUCT = '01a2a973-0000-7000-8000-000000000001';

    private const string VARIANT = '01a2a973-0000-7000-8000-000000000002';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $this->connection->insert('hive_catalog_product_types', [
            'id' => '01a2a973-0000-7000-8000-000000000000',
            'code' => 'shirt',
        ]);
        $this->connection->insert('hive_catalog_products', [
            'id' => self::PRODUCT,
            'product_type_id' => '01a2a973-0000-7000-8000-000000000000',
            'sku' => 'TS',
            'enabled' => 1,
            'created_at' => $now,
            'changed_at' => $now,
        ]);
        $this->connection->insert('hive_catalog_variants', [
            'id' => self::VARIANT,
            'product_id' => self::PRODUCT,
            'sku' => 'TS-S',
            'enabled' => 1,
            'position' => 0,
            'axis_key' => 's',
            'created_at' => $now,
            'changed_at' => $now,
        ]);
        $this->connection->insert('hive_catalog_stock', [
            'item_id' => self::VARIANT,
            'product_id' => self::PRODUCT,
            'variant_id' => self::VARIANT,
            'on_hand' => 1,
        ]);
    }

    public function testTwoBuyersOfTheLastUnitGetItOnce(): void
    {
        $results = ParallelProcesses::run(self::REQUEST, [['take', self::VARIANT, '1'], ['take', self::VARIANT, '1']], ['taken', 'short']);

        self::assertSame(['short', 'taken'], $results);
        self::assertSame(0, $this->onHand());
    }

    public function testParallelDeliveriesLoseNoUnit(): void
    {
        ParallelProcesses::run(self::REQUEST, [['add', self::VARIANT, '5'], ['add', self::VARIANT, '7'], ['add', self::VARIANT, '0']], ['added']);

        self::assertSame(13, $this->onHand());
    }

    public function testAReturnBesideASaleLosesNoUnit(): void
    {
        ParallelProcesses::run(self::REQUEST, [['return', self::VARIANT, '3'], ['take', self::VARIANT, '1']], ['returned', 'taken']);

        self::assertSame(3, $this->onHand());
    }

    public function testARemovedVariantOrProductTakesItsCountAlong(): void
    {
        $this->connection->delete('hive_catalog_variants', [
            'id' => self::VARIANT,
        ]);
        self::assertNull($this->onHand());

        $this->connection->insert('hive_catalog_stock', [
            'item_id' => self::PRODUCT,
            'product_id' => self::PRODUCT,
            'on_hand' => 3,
        ]);
        $this->connection->delete('hive_catalog_products', [
            'id' => self::PRODUCT,
        ]);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM hive_catalog_stock'));
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return MySqlCatalogTestKernel::class;
    }

    private function onHand(): ?int
    {
        $onHand = $this->connection->fetchOne('SELECT on_hand FROM hive_catalog_stock WHERE item_id = ?', [self::VARIANT]);

        return $onHand === false ? null : (int) $onHand;
    }
}
