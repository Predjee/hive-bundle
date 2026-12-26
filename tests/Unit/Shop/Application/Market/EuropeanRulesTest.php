<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Application\Market;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shop\Application\Market\EuropeanRules;
use Yiggle\Hive\Shop\Application\Market\SellingFacts;

final class EuropeanRulesTest extends TestCase
{
    public function testItSaysWhatIsMissing(): void
    {
        self::assertCount(3, new EuropeanRules()->check(new SellingFacts(['DE'], true, [], false, 0)));
        self::assertSame([], new EuropeanRules()->check(new SellingFacts(['DE', 'US'], true, ['DE'], true, 30)));
    }

    public function testAShopForBusinessesOnlyNeedsNoneOfIt(): void
    {
        self::assertSame([], new EuropeanRules()->check(new SellingFacts(['DE'], false, [], false, 0)));
    }

    public function testItCoversTheEuAndItsNeighboursWithTheSameRulesOnly(): void
    {
        $rules = new EuropeanRules();

        self::assertSame(['NL', 'NO'], array_values(array_filter(['NL', 'NO', 'GB', 'CH', 'US'], $rules->covers(...))));
    }

    public function testItNamesTheCountriesWhoseConsumersCannotWithdraw(): void
    {
        [$result] = new EuropeanRules()->check(new SellingFacts(['DE', 'NL', 'US'], true, ['DE'], true, 30));

        self::assertStringContainsString('cannot from NL:', $result->message);
    }
}
