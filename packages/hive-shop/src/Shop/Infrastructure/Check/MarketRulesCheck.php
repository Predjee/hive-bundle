<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Market\MarketRulesInterface;
use Yiggle\Hive\Shop\Application\Market\SellingFactsReader;

/**
 * Whether the shop has what the law asks where it sells, for the countries whose rules are known.
 *
 * @internal
 */
final readonly class MarketRulesCheck implements SetupCheckInterface
{
    private const string LABEL = 'Shop rules';

    private const int NAMED = 5;

    /**
     * @param iterable<MarketRulesInterface> $rules
     */
    public function __construct(
        private SellingFactsReader $facts,
        #[AutowireIterator(MarketRulesInterface::class)]
        private iterable $rules,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $facts = $this->facts->read();
        if ($facts === null) {
            return [];
        }
        $results = [];
        $unknown = $facts->countries;
        foreach ($this->rules as $rules) {
            $others = array_filter($unknown, static fn (string $country): bool => ! $rules->covers($country));
            if (array_any($facts->countries, $rules->covers(...))) {
                $results = [...$results, ...$rules->check($facts)];
            }
            $unknown = $others;
        }
        if ($results === []) {
            $results[] = CheckResult::ok(self::LABEL, 'Nothing is missing that Hive knows of. It is no legal advice: have your texts and terms checked.');
        }

        return $unknown === [] ? $results : [...$results, CheckResult::skipped(self::LABEL, \sprintf('Hive knows no rules for %s: check what the law asks there. A MarketRulesInterface of your own checks it here.', self::named(array_values($unknown))))];
    }

    /**
     * @param list<string> $countries
     */
    private static function named(array $countries): string
    {
        return \count($countries) > self::NAMED ? \sprintf('%d of the countries you sell to', \count($countries)) : implode(', ', $countries);
    }
}
