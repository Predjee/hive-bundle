<?php

declare(strict_types=1);

// For DoorMySqlTest: sells one ticket of a kind, at a time or "-", moves one to another time, or shows it. Prints "sold", "moved" or "gone", or what the door says.

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Kernel\MySqlTicketTestKernel;
use Yiggle\Hive\Ticket\Application\Admin\Message\LetIn;
use Yiggle\Hive\Ticket\Application\Admin\Message\SellAtDoor;
use Yiggle\Hive\Ticket\Application\Door\ClaimedVisit;
use Yiggle\Hive\Ticket\Application\Door\Door;
use Yiggle\Hive\Ticket\Application\Door\DoorTill;
use Yiggle\Hive\Ticket\Application\TicketMaker;
use Yiggle\Hive\Ticket\Application\Times\OtherTime;
use Yiggle\Hive\Ticket\Domain\Model\News;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\PaidWith;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;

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
        $till->sell(new SellAtDoor($occasionId, $id, $partId === '-' ? [] : [$partId], 1, PaidWith::Cash, null));
        echo 'sold';
    } catch (OccasionNotChanged) {
        echo 'gone';
    }
} elseif ($action === 'move') {
    $other = $kernel->getContainer()->get('test.other_time');
    $em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
    assert($em instanceof EntityManagerInterface);
    $ticket = $em->find(Ticket::class, $id);
    assert($other instanceof OtherTime && $ticket instanceof Ticket);
    try {
        $other->change([$ticket], $em->find(TimeSlot::class, $partId) ?? throw new LogicException('It is not there.'));
        echo 'moved';
    } catch (OccasionNotChanged) {
        echo 'gone';
    }
} elseif ($action === 'make' || $action === 'off') {
    $em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
    $maker = $kernel->getContainer()->get('test.maker');
    $news = $kernel->getContainer()->get('test.news');
    assert($em instanceof EntityManagerInterface && $maker instanceof TicketMaker && $news instanceof NewsRepositoryInterface);
    if ($action === 'make') {
        // In one transaction with what the payment stores.
        $em->wrapInTransaction(static fn () => $maker->bringUpToDate($em->find(Submission::class, $id) ?? throw new LogicException('It is not there.')));
    } else {
        $off = new News($em->find(Occasion::class, $occasionId) ?? throw new LogicException('It is not there.'), 'Off', 'Off', new DateTimeImmutable());
        $off->callOff(true);
        $news->add($off);
    }
    echo $action;
} else {
    echo $door->show(new LetIn($occasionId, $partId, $id, new ClaimedVisit(null, null)))->admission->value;
}

$kernel->shutdown();
