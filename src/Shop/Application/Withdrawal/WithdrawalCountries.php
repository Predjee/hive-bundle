<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Withdrawal;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;

/**
 * Whose customers are offered to withdraw. That is the law of their country, or the generosity of the shop, so it is
 * the shop that says so.
 *
 * @internal
 */
final readonly class WithdrawalCountries
{
    /**
     * @param list<string> $countries none for every country
     */
    public function __construct(
        private BusinessProfileInterface $business,
        #[Autowire(param: 'yiggle_hive.shop.withdrawal_countries')]
        private array $countries = [],
    ) {
    }

    /**
     * @param string|null $country null when the customer was not asked, who then is from the country of the shop
     */
    public function includes(?string $country): bool
    {
        return $this->countries === [] || \in_array($country ?? $this->business->country(), $this->countries, true);
    }
}
