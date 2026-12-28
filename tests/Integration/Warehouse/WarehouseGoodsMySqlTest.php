<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Warehouse;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Yiggle\Hive\Tests\Kernel\MySqlWarehouseTestKernel;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Infrastructure\Doctrine\DoctrineGoodsRepository;

/**
 * Two people at one shelf.
 */
final class WarehouseGoodsMySqlTest extends MySqlConcurrencyTestCase
{
    private const string REQUEST = __DIR__ . '/../../Support/Concurrency/warehouse-goods.php';

    private const string BEANS = '01a2a973-0000-7000-8000-000000000001';

    private Place $place;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->place = new Place('A1-14', false);
        $this->em->persist($this->place);
        $this->em->flush();
    }

    public function testTheFirstOnesArePutThereByTwoAtOnce(): void
    {
        self::assertSame(['done', 'done'], $this->together(2, 3));
        self::assertSame(5, $this->units());
    }

    public function testNobodyTakesWhatTheOtherTook(): void
    {
        $this->connection->insert('hive_warehouse_goods', [
            'place_id' => $this->place->getId(),
            'item_id' => self::BEANS,
            'units' => 3,
        ]);

        self::assertSame(['done', 'short'], $this->together(-2, -2));
        self::assertSame(1, $this->units());
    }

    /**
     * On a connection as most sites have it: MySQL then counts the rows it changed, not the rows it found.
     */
    public function testChangingNothingIsNoFirstOne(): void
    {
        $parameters = $this->connection->getParams();
        $parameters['driverOptions'] = [];
        $goods = new DoctrineGoodsRepository(new EntityManager(DriverManager::getConnection($parameters), $this->em->getConfiguration()));

        self::assertTrue($goods->change($this->place, self::BEANS, 3));
        self::assertTrue($goods->change($this->place, self::BEANS, 0));
        self::assertSame(3, $this->units());
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return MySqlWarehouseTestKernel::class;
    }

    /**
     * @return list<string>
     */
    private function together(int ...$units): array
    {
        return ParallelProcesses::run(self::REQUEST, array_map(fn (int $one): array => [$this->place->getId(), self::BEANS, (string) $one], array_values($units)), ['done', 'short']);
    }

    private function units(): int
    {
        return (int) $this->connection->fetchOne('SELECT units FROM hive_warehouse_goods WHERE item_id = ?', [self::BEANS]);
    }
}
