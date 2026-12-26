# The customer account

> **Who is this for:** developers who add to the customer account, or whose site has a login of its own.
> **What you will know:** how to add a section, use another login, and know in your own code who is looking.

| `@api` type | Role |
|-------------|------|
| `Account\Application\Section\AccountSectionInterface` | One part of the account page (autoconfigured). |
| `Account\Application\Customer\CurrentCustomerInterface` | Who is logged in. |
| `Account\Application\Customer\Customer` | Their contact, name and address. |

## A section of your own

```php
// src/Account/Warranties.php
<?php

declare(strict_types=1);

namespace App\Account;

use App\Repository\WarrantyRepository;
use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Account\Application\Section\AccountSectionInterface;

final readonly class Warranties implements AccountSectionInterface
{
    public function __construct(
        private WarrantyRepository $warranties,
    ) {
    }

    public function key(): string
    {
        return 'app.warranties';
    }

    public function position(): int
    {
        return 150;
    }

    public function template(): string
    {
        return 'account/warranties.html.twig';
    }

    public function view(Customer $customer, string $locale): ?array
    {
        $warranties = $this->warranties->ofContacts($customer->contactIds);

        return $warranties === [] ? null : ['warranties' => $warranties];
    }
}
```

The bundle's sections are at 100 (orders), 200 (what somebody sent) and 900 (their details). Return `null` to leave the section out. Ask
for `contactIds`, all contacts of the person, and never for more: nothing else checks what you return.

## Your site has its own login

Alias `CurrentCustomerInterface` to a class that finds the contact of your user. The account page, its sections and the rules for Sulu's
target groups then work with your login:

```php
// src/Account/MemberIsCustomer.php
<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\Member;
use Symfony\Bundle\SecurityBundle\Security;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Account\Application\Customer\Customer;

final readonly class MemberIsCustomer implements CurrentCustomerInterface
{
    public function __construct(
        private Security $security,
    ) {
    }

    public function get(): ?Customer
    {
        $member = $this->security->getUser();

        return $member instanceof Member ? new Customer($member->contactId, [$member->contactId], $member->name, $member->email) : null;
    }
}
```

```yaml
# config/services.yaml
services:
    Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface:
        alias: App\Account\MemberIsCustomer
```

## Who is looking, in your own code

Inject `CurrentCustomerInterface` and call `get()`. The answer is personal: make the response private, or everybody gets the page of the first
visitor from the cache. To change content on cached pages, use Sulu's target groups
([Customer account](../../user/account.md#show-content-by-what-somebody-bought)).

## Your own groups for prices

[Prices are agreed](../../user/shop.md#prices-for-a-group-or-for-more-at-once) with groups, and `Shop\Application\Price\BuyerGroupsInterface` says which there
are and which the visitor is in. The account answers with the groups of contacts. When your customers and their groups live in another system, alias it to
a class of your own; the account can then stay off:

```php
use Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface;

final readonly class ErpCustomerGroups implements BuyerGroupsInterface
{
    public function __construct(private Security $security, private ErpClient $erp)
    {
    }

    public function names(): array
    {
        return $this->erp->customerGroups(); // ['gold' => 'Gold', 'dealer' => 'Dealers']
    }

    public function ofVisitor(): array
    {
        $user = $this->security->getUser();

        return $user instanceof Member ? [$user->customerGroup()] : [];
    }
}
```

```yaml
# config/services.yaml
services:
    Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface: '@App\Shop\ErpCustomerGroups'
```

It is asked in the cart, the checkout and the request for a visitor's own prices, never while a page is made that is cached for others.
