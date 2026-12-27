<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Market;

use Yiggle\Hive\Shared\Application\Check\CheckResult;

/**
 * What the EU asks of every shop that sells to its consumers, also one from outside it.
 *
 * @internal
 */
final readonly class EuropeanRules implements MarketRulesInterface
{
    /**
     * The EU, with Iceland, Liechtenstein and Norway, which follow its consumer law.
     */
    private const array COUNTRIES = [
        'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IS', 'IT', 'LI', 'LT', 'LU', 'LV', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK',
    ];

    private const string LABEL = 'Selling in the EU';

    private const int LOWEST_PRICE_DAYS = 30;

    #[\Override]
    public function covers(string $country): bool
    {
        return \in_array($country, self::COUNTRIES, true);
    }

    #[\Override]
    public function check(SellingFacts $facts): array
    {
        if (! $facts->toConsumers) {
            return [];
        }

        return array_values(array_filter([
            self::withdrawal(array_values(array_diff(array_filter($facts->countries, $this->covers(...)), $facts->withdrawFrom))),
            $facts->mailsDocuments ? null : CheckResult::warning(self::LABEL, 'The confirmation of an order carries no files, while the customer must get the terms and the notice on the legal guarantee to keep: add them to an extra text of the mail to the customer, in the settings of each checkout.'),
            $facts->lowestPriceDays >= self::LOWEST_PRICE_DAYS ? null : CheckResult::warning(self::LABEL, 'A reduction must show the lowest price of at least 30 days before it: raise shop.lowest_price_days.'),
        ]));
    }

    /**
     * @param list<string> $missing countries whose customers cannot withdraw online
     */
    private static function withdrawal(array $missing): ?CheckResult
    {
        return $missing === [] ? null : CheckResult::warning(self::LABEL, \sprintf('Consumers must be able to withdraw online, and cannot from %s: put a form online under Sales > Withdrawal and {{ hive_withdrawal_link() }} in the footer of the site, and name the country in shop.withdrawal_countries if you use it.', implode(', ', $missing)));
    }
}
