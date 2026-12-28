<?php

declare(strict_types=1);

// For RefundReservationMySqlTest: the provider says that a refund was made. Prints "settled".

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Yiggle\Hive\Ordering\Application\Refund\RefundSettlement;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\RefundRepository;
use Yiggle\Hive\Payment\Infrastructure\Doctrine\SubmissionPaymentRepository;
use Yiggle\Hive\Tests\Kernel\MySqlTestKernel;

require __DIR__ . '/../../../vendor/autoload.php';

[, $refundId, $startAt] = $_SERVER['argv'];

$kernel = new MySqlTestKernel('test', false);
$kernel->boot();
$registry = $kernel->getContainer()->get('doctrine');
$em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
assert($registry instanceof ManagerRegistry && $em instanceof EntityManagerInterface);
$refund = $em->find(Refund::class, $refundId) ?? throw new LogicException('No refund.');

time_sleep_until((float) $startAt);

new RefundSettlement(new RefundRepository($em), new SubmissionPaymentRepository($registry), new EventDispatcher(), new NativeClock(), new NullLogger())->settle($refund, RefundStatus::Refunded, 're_' . substr($refundId, -6));
echo 'settled';

$kernel->shutdown();
