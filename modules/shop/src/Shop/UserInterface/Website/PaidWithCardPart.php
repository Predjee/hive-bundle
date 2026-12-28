<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Submission\UserInterface\Flow\FlowPart;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPartsInterface;

/**
 * On the page after an order: what a gift card paid of it, as the total alone says nothing about that.
 *
 * @internal
 */
final readonly class PaidWithCardPart implements FlowPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            FlowPart::Settled->value => '@YiggleHive/shop/_paid_with_card.html.twig',
        ];
    }
}
