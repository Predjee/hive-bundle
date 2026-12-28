<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

/**
 * @internal
 */
enum PaidWith: string
{
    case Online = 'online';

    /**
     * Money from before, such as a gift card.
     */
    case Prepaid = 'prepaid';

    case ByHand = 'by_hand';
}
