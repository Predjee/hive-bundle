<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Account\Application\Customer\Customer;

/**
 * A section with a page of its own in the account, and a place in its menu. What `view()` returns is the summary on the first page.
 *
 * @api
 */
interface AccountPageInterface extends AccountSectionInterface
{
    /**
     * Its place in the address, such as `warranties`: lower case letters, digits and dashes.
     */
    public function slug(): string;

    /**
     * What the menu says, in the language of the visitor.
     */
    public function title(string $locale): string;

    /**
     * Only what belongs to this customer: nothing else checks it.
     *
     * @param string|null $item what comes after the slug in the address, such as the reference of an order
     *
     * @return AccountPage|null null when there is no such page
     */
    public function page(Customer $customer, string $locale, ?string $item): ?AccountPage;
}
