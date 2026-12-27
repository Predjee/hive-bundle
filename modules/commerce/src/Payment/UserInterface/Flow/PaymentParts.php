<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\UserInterface\Flow;

use Yiggle\Hive\Submission\UserInterface\Flow\FlowPart;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPartsInterface;

/**
 * What became of the payment, for a visitor who comes back from it.
 *
 * @internal
 */
final readonly class PaymentParts implements FlowPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            FlowPart::PaymentResult->value => '@YiggleHive/payment/flow/_payment_result.html.twig',
        ];
    }
}
