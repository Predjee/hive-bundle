<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\Flow;

use Yiggle\Hive\Submission\UserInterface\Flow\FlowPart;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPartsInterface;

/**
 * What a form costs, beside it and after sending.
 *
 * @internal
 */
final readonly class ReceiptParts implements FlowPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            FlowPart::Receipt->value => '@YiggleHive/pricing/flow/_receipt.html.twig',
            FlowPart::MobileReceipt->value => '@YiggleHive/pricing/flow/_receipt_mobile.html.twig',
            FlowPart::Review->value => '@YiggleHive/pricing/flow/_receipt_review.html.twig',
            FlowPart::Ordered->value => '@YiggleHive/pricing/order_summary/_order_summary.html.twig',
        ];
    }
}
