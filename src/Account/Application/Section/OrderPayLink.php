<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Application\PaymentRetryUrlGeneratorInterface;
use Yiggle\Hive\Payment\Application\RetryablePayments;

/**
 * @internal
 */
final readonly class OrderPayLink
{
    public function __construct(
        private ?PaymentRetryUrlGeneratorInterface $links = null,
        private ?RetryablePayments $retryable = null,
    ) {
    }

    /**
     * Null when nothing has to be paid online any more.
     */
    public function of(OrderInterface $order): ?string
    {
        $isOpen = $order->getState() === OrderState::Placed && $this->retryable?->allows($order->getSubmission()) === true;

        return $isOpen ? $this->links?->generate($order->getSubmission()) : null;
    }
}
