<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Application\PayAgainInterface;

/**
 * @internal
 */
final readonly class OrderPayLink
{
    public function __construct(
        private ?PayAgainInterface $payAgain = null,
    ) {
    }

    /**
     * Null when nothing has to be paid online any more.
     */
    public function of(OrderInterface $order): ?string
    {
        return $order->getState() === OrderState::Placed ? $this->payAgain?->urlFor($order->getSubmission()) : null;
    }
}
