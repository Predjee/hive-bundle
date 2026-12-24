<?php

declare(strict_types=1);

// For StockMySqlTest: takes or adds units of an item. Prints "taken", "short" or "added".

use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;
use Yiggle\Hive\Tests\Kernel\MySqlCatalogTestKernel;

require __DIR__ . '/../../../vendor/autoload.php';

[, $action, $itemId, $units, $startAt] = $_SERVER['argv'];

$kernel = new MySqlCatalogTestKernel('test', false);
$kernel->boot();
$stock = $kernel->getContainer()->get(StockInterface::class);
assert($stock instanceof StockInterface);
$repository = $kernel->getContainer()->get(StockRepositoryInterface::class);
assert($repository instanceof StockRepositoryInterface);

time_sleep_until((float) $startAt);

try {
    if ($action === 'add') {
        $repository->adjust($itemId, (int) $units);
        echo 'added';
    } else {
        $stock->take($itemId, (int) $units);
        echo 'taken';
    }
} catch (NotEnoughStock) {
    echo 'short';
}

$kernel->shutdown();
