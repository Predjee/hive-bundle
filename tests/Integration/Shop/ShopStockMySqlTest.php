<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Shop;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Kernel\MySqlShopTestKernel;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;

/**
 * The last unit is never sold twice, and one payment never takes its units twice.
 */
final class ShopStockMySqlTest extends MySqlConcurrencyTestCase
{
    private const string REQUEST = __DIR__ . '/../../Support/Concurrency/shop-stock.php';

    private const string POSTER = '01a2a973-0000-7000-8000-000000000001';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $now = new \DateTimeImmutable()->format('Y-m-d H:i:s');
        $this->connection->insert('hive_catalog_product_types', [
            'id' => '01a2a973-0000-7000-8000-000000000000',
            'code' => 'poster',
        ]);
        $this->connection->insert('hive_catalog_products', [
            'id' => self::POSTER,
            'product_type_id' => '01a2a973-0000-7000-8000-000000000000',
            'sku' => 'P',
            'enabled' => 1,
            'created_at' => $now,
            'changed_at' => $now,
        ]);
        $this->connection->insert('hive_catalog_stock', [
            'item_id' => self::POSTER,
            'product_id' => self::POSTER,
            'on_hand' => 3,
        ]);
        $form = new Form('checkout');
        $form->rename('Checkout');
        $this->em->persist($form);
        foreach (['order-a', 'order-b'] as $uuid) {
            $this->em->persist(new Submission($form, $uuid));
        }
        $this->em->flush();
    }

    public function testTwoOrdersNeverHoldTheSameUnits(): void
    {
        self::assertSame(['done', 'short'], $this->together(['hold', 'order-a', '2'], ['hold', 'order-b', '2']));
        self::assertSame(3, $this->onHand(), 'Held units are still on hand.');
    }

    public function testAPaymentReportedTwiceAtOnceTakesItsUnitsOnce(): void
    {
        $this->together(['hold', 'order-a', '2'], ['hold', 'order-b', '1']);

        $this->together(['sell', 'order-a', '0'], ['sell', 'order-a', '0']);

        self::assertSame(1, $this->onHand());
    }

    public function testARefundBesideASaleLosesNoUnit(): void
    {
        $this->together(['hold', 'order-a', '2'], ['hold', 'order-b', '1']);
        $this->together(['sell', 'order-a', '0'], ['sell', 'order-a', '0']);

        $this->together(['refund', 'order-a', '1'], ['sell', 'order-b', '0']);

        self::assertSame(1, $this->onHand());
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return MySqlShopTestKernel::class;
    }

    /**
     * @param array{string, string, string} $first  action, order and units
     * @param array{string, string, string} $second
     *
     * @return list<string>
     */
    private function together(array $first, array $second): array
    {
        return ParallelProcesses::run(self::REQUEST, array_map(static fn (array $request): array => [$request[0], $request[1], self::POSTER, $request[2]], [$first, $second]), ['done', 'short']);
    }

    private function onHand(): int
    {
        return (int) $this->connection->fetchOne('SELECT on_hand FROM hive_catalog_stock WHERE item_id = ?', [self::POSTER]);
    }
}
