# The customer account

> **Who is this for:** developers who add to the customer account, or whose site has a login of its own.
> **What you will know:** how to make the account look like your site, add a section, use another login, and know in your own code who is looking.

| `@api` type | Role |
|-------------|------|
| `Account\Application\Section\AccountSectionInterface` | One part of the account page (autoconfigured). |
| `Account\Application\Section\AccountPageInterface` | A section with a page and a place in the menu. |
| `Account\Application\Section\AccountPage` | What that page shows. |
| `Account\Application\Customer\CurrentCustomerInterface` | Who is logged in. |
| `Account\Application\Customer\Customer` | Their contact, name and address. |

```mermaid
flowchart LR
    Who["CurrentCustomerInterface<br/>who is looking"] --> Page["My account"]
    Orders["Orders"] --> Page
    Sent["What you sent us"] --> Page
    Details["My details"] --> Page
    Yours["Your AccountSectionInterface"] --> Page
    Page --> Own["Or as parts on a page<br/>of your own"]
```

## Make it your own

Go as far as your site needs. Each step works without the next.

1. **Colours and shapes** come from your house style, and `theme.classes` puts your own CSS classes on every element.
2. **One block of a template.** The frame, the title and the menu are blocks of `account/account.html.twig` and count for all pages;
   `yiggle:hive:template` starts an override with only the block you change.
3. **Your own page.** Make an ordinary page in Sulu, with the texts, pictures and layout an editor likes, and put the parts where you want them:

```twig
{# templates/pages/my-account.html.twig #}
{% extends 'base.html.twig' %}

{% block content %}
    <h1>{{ content.title }}</h1>
    {{ hive_account_part('login') }}
    <div class="two-columns">
        {{ hive_account_part('orders') }}
        {{ hive_account_part('details') }}
    </div>
{% endblock %}
```

`login` shows the form to who is not logged in, and a name and *Log out* to who is. The other parts stay empty until somebody logs in. After the link in the
mail people are back on your page. The parts load in frames of their own, so the page is the same for everybody and stays in the cache. They
need Turbo and JavaScript; a browser without it gets a link to the account.

To let editors choose the parts, offer them in a block:

```xml
<type name="account_part">
    <meta><title lang="en">Part of the account</title></meta>
    <properties>
        <property name="part" type="single_select" mandatory="true">
            <params>
                <param name="default_value" value="orders"/>
                <param name="values" type="collection">
                    <param name="login"><meta><title lang="en">Log in and out</title></meta></param>
                    <param name="orders"><meta><title lang="en">Orders</title></meta></param>
                    <param name="sent"><meta><title lang="en">What they sent</title></meta></param>
                    <param name="details"><meta><title lang="en">Their details</title></meta></param>
                </param>
            </params>
        </property>
    </properties>
</type>
```

```twig
{{ hive_account_part(block.part) }}
```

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

### With a page

Implement `AccountPageInterface` instead, and the section gets a place in the menu, a page at `/_hive/en/account/warranties`, and works as
`hive_account_part('warranties')`:

```php
    public function slug(): string
    {
        return 'warranties';
    }

    public function title(string $locale): string
    {
        return $this->translator->trans('account.warranties', locale: $locale);
    }

    public function page(Customer $customer, string $locale, ?string $item): ?AccountPage
    {
        $warranties = $this->warranties->ofContacts($customer->contactIds);
        if ($item === null) {
            return new AccountPage('account/warranties.html.twig', ['warranties' => $warranties]);
        }
        $one = $warranties[$item] ?? null; // /_hive/en/account/warranties/W-1024

        return $one === null ? null : new AccountPage('account/warranty.html.twig', ['warranty' => $one]);
    }
```

`null` is a page that does not exist. Link to one with `hive_account_url('warranties', 'W-1024')`.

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

## A link on an order

Implement `Shop\Application\Customer\OrderLinksInterface` to add a button to the page of an order, such as a warranty claim. It is autoconfigured; return no link when there is nothing to do with that
order.

```php
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Customer\OrderLink;
use Yiggle\Hive\Shop\Application\Customer\OrderLinksInterface;

final readonly class WarrantyLink implements OrderLinksInterface
{
    public function of(OrderInterface $order, string $locale): array
    {
        return [new OrderLink('/' . $locale . '/warranty/' . $order->getSubmission()->getReference(), 'Claim warranty')];
    }
}
```
