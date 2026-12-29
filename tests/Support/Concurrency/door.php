<?php

declare(strict_types=1);

// For DoorMySqlTest: sells one ticket of a kind, or shows a ticket. Prints "sold" or "gone", or what the door says.

use Yiggle\Hive\Tests\Kernel\MySqlTicketTestKernel;
use Yiggle\Hive\Ticket\Application\Admin\Message\LetIn;
use Yiggle\Hive\Ticket\Application\Admin\Message\SellAtDoor;
use Yiggle\Hive\Ticket\Application\Door\ClaimedVisit;
use Yiggle\Hive\Ticket\Application\Door\Door;
use Yiggle\Hive\Ticket\Application\Door\DoorTill;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\PaidWith;

require __DIR__ . '/../../../vendor/autoload.php';

[, $action, $occasionId, $id, $partId, $startAt] = $_SERVER['argv'];

$kernel = new MySqlTicketTestKernel('test', false);
$kernel->boot();
$door = $kernel->getContainer()->get('test.door');
$till = $kernel->getContainer()->get('test.till');
assert($door instanceof Door && $till instanceof DoorTill);

time_sleep_until((float) $startAt);

if ($action === 'sell') {
    try {
        $till->sell(new SellAtDoor($occasionId, $id, null, 1, PaidWith::Cash, null));
        echo 'sold';
    } catch (OccasionNotChanged) {
        echo 'gone';
    }
} else {
    echo $door->show(new LetIn($occasionId, $partId, $id, new ClaimedVisit(null, null)))->admission->value;
}

$kernel->shutdown();
