<?php

declare(strict_types=1);

// For PaymentClaimMySqlTest: a double click on "Pay". Prints "started" or "joined"; both with the same checkout.

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Payment\Application\PaymentHold;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistry;
use Yiggle\Hive\Payment\Application\PaymentStart;
use Yiggle\Hive\Payment\Infrastructure\Doctrine\SubmissionPaymentRepository;
use Yiggle\Hive\Submission\Infrastructure\Doctrine\SubmissionRepository;
use Yiggle\Hive\Tests\Kernel\MySqlTestKernel;
use Yiggle\Hive\Tests\Support\Kernel\Payment\TestPaymentProvider;

require __DIR__ . '/../../../vendor/autoload.php';

[, $submissionUuid, $startAt] = $_SERVER['argv'];

$kernel = new MySqlTestKernel('test', false);
$kernel->boot();
$registry = $kernel->getContainer()->get('doctrine');
assert($registry instanceof ManagerRegistry);
$submissions = new SubmissionRepository($registry);
$payments = new SubmissionPaymentRepository($registry);
$hold = new PaymentHold($submissions, $payments);
$start = new PaymentStart(new PaymentProviderRegistry(new ServiceLocator([
    'test' => static function (): TestPaymentProvider {
        // The other process sees an attempt without a checkout for a while.
        usleep(600_000);

        return new TestPaymentProvider();
    },
])), $payments, $hold, new NativeClock());
$submission = $submissions->findByUuid($submissionUuid) ?? throw new LogicException('No submission.');

time_sleep_until((float) $startAt);

$attempt = $hold->take($submission->getForm(), $submission, 'test');
$isStartedHere = $start->start($attempt);
echo $attempt->payment->getCheckoutUrl() !== 'https://payments.example/checkout' ? 'nowhere' : ($isStartedHere ? 'started' : 'joined');

$kernel->shutdown();
