<?php

declare(strict_types=1);

// For WarehouseGoodsMySqlTest: puts units on a place, or takes them off. Prints "done" or "short".

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Tests\Kernel\MySqlWarehouseTestKernel;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;

require __DIR__ . '/../../../vendor/autoload.php';

[, $placeId, $itemId, $units, $startAt] = $_SERVER['argv'];

$kernel = new MySqlWarehouseTestKernel('test', false);
$kernel->boot();
$goods = $kernel->getContainer()->get('test.warehouse_goods');
assert($goods instanceof GoodsRepositoryInterface);
$em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
assert($em instanceof EntityManagerInterface);
$place = $em->find(Place::class, $placeId);
assert($place instanceof Place);

time_sleep_until((float) $startAt);

echo $goods->exclusively([$place], static fn (): bool => $goods->change($place, $itemId, (int) $units)) ? 'done' : 'short';

$kernel->shutdown();
