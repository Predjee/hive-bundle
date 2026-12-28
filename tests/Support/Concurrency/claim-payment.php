<?php

declare(strict_types=1);

// For PaymentClaimMySqlTest, like a webhook and the customer's return arriving together. Prints "told" when this process told
// that the submission is complete, else "quiet".

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\OrderRepository;
use Yiggle\Hive\Payment\Application\Mail\PaymentMailTypes;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistry;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Infrastructure\Doctrine\SubmissionPaymentRepository;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;
use Yiggle\Hive\Submission\Infrastructure\Doctrine\SubmissionRepository;
use Yiggle\Hive\Tests\Kernel\MySqlTestKernel;
use Yiggle\Hive\Tests\Support\Kernel\Payment\TestPaymentProvider;
use Yiggle\Hive\Tests\Support\Payment\PaymentStatusProcessors;
use Yiggle\Hive\Tests\Support\Shared\RecordingBus;

require __DIR__ . '/../../../vendor/autoload.php';

[, $reference, $startAt] = $_SERVER['argv'];

$kernel = new MySqlTestKernel('test', false);
$kernel->boot();
$registry = $kernel->getContainer()->get('doctrine');
assert($registry instanceof ManagerRegistry);
$payments = new SubmissionPaymentRepository($registry);
$provider = new TestPaymentProvider();
$provider->status = PaymentStatus::Completed;
$told = false;
$events = new EventDispatcher();
$events->addListener(SubmissionCompletedEvent::class, static function () use (&$told): void {
    $told = true;
});
$processor = PaymentStatusProcessors::build(new SubmissionRepository($registry), new PaymentProviderRegistry(new ServiceLocator([
    'test' => static fn (): TestPaymentProvider => $provider,
])), $events, new RecordingBus(), $payments, new PaymentMailTypes($payments), orders: new OrderRepository($registry));
$payments->findByProviderReference('test', $reference);

time_sleep_until((float) $startAt);

$processor->processByTransactionId('test', $reference);
echo $told ? 'told' : 'quiet';

$kernel->shutdown();
