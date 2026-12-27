# Rules of a market

> **Who is this for:** developers of a shop that sells to countries whose rules Hive does not know.
> **What you will know:** how `yiggle:hive:check` learns what the law there asks.

`Shop\Application\Market\MarketRulesInterface` (autoconfigured) says which countries it covers and what is missing. It is asked once the shop has a
checkout online and sells to one of them. `SellingFacts` tells how the shop is set up; inject your own services for anything else. The EU and the EEA are
built in, and yours come beside them.

```php
// src/HiveForm/SwissRules.php
<?php

declare(strict_types=1);

namespace App\HiveForm;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shop\Application\Market\MarketRulesInterface;
use Yiggle\Hive\Shop\Application\Market\SellingFacts;

final readonly class SwissRules implements MarketRulesInterface
{
    public function covers(string $country): bool
    {
        return $country === 'CH';
    }

    public function check(SellingFacts $facts): array
    {
        return $facts->mailsDocuments ? [] : [
            CheckResult::warning('Selling in Switzerland', 'Our lawyer wants the terms with every confirmation.'),
        ];
    }
}
```

What the customer reads is no code: editors show texts and attach files per country and language, see
[Selling by the rules](../../user/selling-rules.md). `shop.lowest_price_days` and `shop.price_units` set how reductions and unit prices are shown.

```mermaid
flowchart LR
    Sells["Countries you sell to"] --> Check["yiggle:hive:check"]
    EU["Rules of the EU and EEA"] --> Check
    Yours["Your MarketRulesInterface"] --> Check
    Check --> Known["What is missing, per country"]
    Check --> Unknown["For which country<br/>it knows no rules"]
```

## Refuse or change an order

A rule that has to stop an order, such as an age or a country you may not send something to, belongs in
`Submission\Application\Flow\SubmittedDataProcessorInterface` (autoconfigured). It gets the answers per step just before they are stored and returns
them, changed or not. Throw `SubmittedDataRejected` with a translation key of the `yiggle_hive` domain to refuse: nothing is stored and the visitor sees
the message.

Do you use an answer only you know the role of? Implement `Form\Application\Admin\Field\RoleUsersInterface` (autoconfigured), so editors can give a
field that role.
