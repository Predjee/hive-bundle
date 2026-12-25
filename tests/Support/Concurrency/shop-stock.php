<?php

declare(strict_types=1);

// For ShopStockMySqlTest: holds, sells or gives back units for a stored submission. Prints "done" or "short".

use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Submission\Application\Availability\ItemUnavailable;
use Yiggle\Hive\Tests\Kernel\MySqlShopTestKernel;

require __DIR__ . '/../../../vendor/autoload.php';

[, $action, $submission, $itemId, $units, $startAt] = $_SERVER['argv'];

$kernel = new MySqlShopTestKernel('test', false);
$kernel->boot();
$stock = $kernel->getContainer()->get('test.shop_availability');
assert($stock instanceof ShopAvailability);

time_sleep_until((float) $startAt);

try {
    match ($action) {
        'hold' => $stock->reserve(ShopAvailability::reference($itemId), (int) $units, $submission, new DateTimeImmutable('+30 minutes')),
        'sell' => $stock->confirm($submission),
        'refund' => $stock->releaseUnits(ShopAvailability::reference($itemId), (int) $units, $submission),
        default => throw new InvalidArgumentException($action),
    };
    echo 'done';
} catch (ItemUnavailable) {
    echo 'short';
}

$kernel->shutdown();
