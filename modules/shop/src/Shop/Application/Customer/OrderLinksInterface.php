<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * What else a customer can do with an order, shown on its page in the account. Autoconfigured.
 *
 * @api
 */
#[AutoconfigureTag]
interface OrderLinksInterface
{
    /**
     * @return list<OrderLink> none when there is nothing to do
     */
    public function of(OrderInterface $order, string $locale): array;
}
