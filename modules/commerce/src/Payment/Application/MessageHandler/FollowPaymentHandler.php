<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Payment\Application\Message\FollowPayment;
use Yiggle\Hive\Payment\Application\PaymentStatusProcessor;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class FollowPaymentHandler
{
    public function __construct(
        private SubmissionPaymentStoreInterface $payments,
        private PaymentStatusProcessor $processor,
    ) {
    }

    public function __invoke(FollowPayment $message): void
    {
        $payment = $this->payments->get($message->paymentId);
        if ($payment !== null) {
            $this->processor->process($payment);
        }
    }
}
