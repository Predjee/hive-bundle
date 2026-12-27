<?php

declare(strict_types=1);

// For SendOrderMySqlTest: sends everything of an order. Prints "sent" or "refused".

use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Tests\Kernel\MySqlShopTestKernel;

require __DIR__ . '/../../../vendor/autoload.php';

[, $orderId, $startAt] = $_SERVER['argv'];

$kernel = new MySqlShopTestKernel('test', false);
$kernel->boot();
$handling = $kernel->getContainer()->get('test.order_handling');
assert($handling instanceof OrderHandlingInterface);

time_sleep_until((float) $startAt);

try {
    echo $handling->move($orderId, FulfilmentState::Sent, tellCustomer: false) ? 'sent' : 'refused';
} catch (DomainException) {
    echo 'refused';
}

$kernel->shutdown();
