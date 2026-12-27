<?php

declare(strict_types=1);

// For SendOrderMySqlTest: closes a box of a round. Prints "closed" or "refused".

use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Tests\Kernel\MySqlShopTestKernel;

require __DIR__ . '/../../../vendor/autoload.php';

[, $roundId, $orderId, $startAt] = $_SERVER['argv'];

$kernel = new MySqlShopTestKernel('test', false);
$kernel->boot();
$rounds = $kernel->getContainer()->get('test.pick_rounds');
assert($rounds instanceof PickRoundRepositoryInterface);

time_sleep_until((float) $startAt);

try {
    $rounds->change($roundId, static fn (PickRound $round) => $round->close($orderId, new DateTimeImmutable()));
    echo 'closed';
} catch (PickingRefused) {
    echo 'refused';
}

$kernel->shutdown();
