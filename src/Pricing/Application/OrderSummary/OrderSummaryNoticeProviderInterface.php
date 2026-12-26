<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application\OrderSummary;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Implement it to tell the visitor something above the order summary of a form in progress, such as how much more to
 * order for a present. It is asked for every rendering, more than once per request.
 *
 * @api
 */
#[AutoconfigureTag]
interface OrderSummaryNoticeProviderInterface
{
    /**
     * @return iterable<OrderSummaryNotice>
     */
    public function notices(FormInterface $form, Money $total): iterable;
}
